<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\NotificationSenderService;
use App\Services\Providers\Exceptions\TransientProviderException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RetryTest extends TestCase
{
    use RefreshDatabase;

    private function createNotification(string $subscriberId = 'user_1', string $channel = 'sms'): Notification
    {
        $batch = NotificationBatch::create([
            'idempotency_key' => Str::uuid()->toString(),
            'channel'         => $channel,
            'message'         => 'Hello',
            'priority'        => 'transactional',
        ]);

        return Notification::create([
            'id'            => Str::uuid()->toString(),
            'batch_id'      => $batch->id,
            'subscriber_id' => $subscriberId,
            'status'        => NotificationStatus::Queued,
        ]);
    }

    public function test_permanent_failure_drops_notification_immediately(): void
    {
        $notification = $this->createNotification('invalid_bad_number');

        $job = new SendNotificationJob($notification->id);
        $job->handle(app(NotificationSenderService::class));

        $this->assertDatabaseHas('notifications', [
            'id'     => $notification->id,
            'status' => NotificationStatus::Dropped->value,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'id'     => $notification->id,
            'status' => NotificationStatus::Delivered->value,
        ]);
    }

    public function test_permanent_failure_stores_error_message(): void
    {
        $notification = $this->createNotification('invalid_bad_number');

        $job = new SendNotificationJob($notification->id);
        $job->handle(app(NotificationSenderService::class));

        $notification->refresh();
        $this->assertNotNull($notification->error);
        $this->assertStringContainsString('invalid_bad_number', $notification->error);
    }

    public function test_transient_failure_rethrows_for_retry(): void
    {
        config(['services.sms_failure_rate' => 1.0]);

        $notification = $this->createNotification('user_1');

        $job = new SendNotificationJob($notification->id);

        $this->expectException(TransientProviderException::class);

        $job->handle(app(NotificationSenderService::class));
    }

    public function test_transient_failure_sets_status_to_sent_before_throwing(): void
    {
        config(['services.sms_failure_rate' => 1.0]);

        $notification = $this->createNotification('user_1');

        $job = new SendNotificationJob($notification->id);

        try {
            $job->handle(app(NotificationSenderService::class));
        } catch (TransientProviderException) {
            // expected
        }

        $this->assertDatabaseHas('notifications', [
            'id'     => $notification->id,
            'status' => NotificationStatus::Sent->value,
        ]);
    }

    public function test_failed_hook_drops_notification_after_max_retries(): void
    {
        $notification = $this->createNotification('user_1');
        $notification->update(['status' => NotificationStatus::Sent]);

        $job = new SendNotificationJob($notification->id);
        $job->failed(new TransientProviderException('Gateway timeout'));

        $this->assertDatabaseHas('notifications', [
            'id'     => $notification->id,
            'status' => NotificationStatus::Dropped->value,
            'error'  => 'Gateway timeout',
        ]);
    }

    public function test_failed_hook_does_not_overwrite_delivered_status(): void
    {
        $notification = $this->createNotification('user_1');
        $notification->update(['status' => NotificationStatus::Delivered]);

        $job = new SendNotificationJob($notification->id);
        $job->failed(new TransientProviderException('Late failure'));

        $this->assertDatabaseHas('notifications', [
            'id'     => $notification->id,
            'status' => NotificationStatus::Delivered->value,
        ]);
    }

    public function test_already_processed_notification_is_skipped(): void
    {
        $notification = $this->createNotification('user_1');
        $notification->update(['status' => NotificationStatus::Delivered]);

        $originalAttempts = $notification->attempts;

        $job = new SendNotificationJob($notification->id);
        $job->handle(app(NotificationSenderService::class));

        $notification->refresh();
        $this->assertEquals($originalAttempts, $notification->attempts);
        $this->assertEquals(NotificationStatus::Delivered, $notification->status);
    }

    public function test_attempts_counter_increments_on_each_try(): void
    {
        config(['services.sms_failure_rate' => 1.0]);

        $notification = $this->createNotification('user_1');

        $job = new SendNotificationJob($notification->id);

        try {
            $job->handle(app(NotificationSenderService::class));
        } catch (TransientProviderException) {}

        $notification->refresh();
        $this->assertEquals(1, $notification->attempts);
    }
}
