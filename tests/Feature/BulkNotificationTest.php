<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BulkNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'channel'        => 'sms',
            'message'        => 'Test message',
            'priority'       => 'transactional',
            'subscriber_ids' => ['user_1', 'user_2', 'user_3'],
        ], $overrides);
    }

    public function test_bulk_request_returns_202_with_batch_info(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/v1/notifications/bulk', $this->validPayload());

        $response->assertStatus(202)
            ->assertJsonStructure(['batch_id', 'status', 'queued_count'])
            ->assertJsonFragment(['status' => 'queued', 'queued_count' => 3]);
    }

    public function test_bulk_request_persists_batch_and_notifications(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload());

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseHas('notifications', ['status' => 'queued']);
    }

    public function test_transactional_priority_dispatches_to_transactional_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'priority' => 'transactional',
        ]));

        Queue::assertPushedOn('notifications_transactional', SendNotificationJob::class);
    }

    public function test_marketing_priority_dispatches_to_marketing_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'priority' => 'marketing',
        ]));

        Queue::assertPushedOn('notifications_marketing', SendNotificationJob::class);
    }

    public function test_dispatches_one_job_per_subscriber(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'subscriber_ids' => ['a', 'b', 'c', 'd'],
        ]));

        Queue::assertPushed(SendNotificationJob::class, 4);
    }

    public function test_duplicate_idempotency_key_returns_same_batch_id(): void
    {
        Queue::fake();

        $key = 'test-idempotency-key-123';

        $first = $this->postJson('/api/v1/notifications/bulk', $this->validPayload(), [
            'Idempotency-Key' => $key,
        ]);

        $second = $this->postJson('/api/v1/notifications/bulk', $this->validPayload(), [
            'Idempotency-Key' => $key,
        ]);

        $first->assertStatus(202);
        $second->assertStatus(200);
        $this->assertEquals($first->json('batch_id'), $second->json('batch_id'));
    }

    public function test_duplicate_idempotency_key_does_not_create_new_records(): void
    {
        Queue::fake();

        $key = 'dedup-key-456';

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload(), [
            'Idempotency-Key' => $key,
        ]);

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload(), [
            'Idempotency-Key' => $key,
        ]);

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 3);
    }

    public function test_full_chain_processes_notification_to_delivered(): void
    {
        // QUEUE_CONNECTION=sync in phpunit.xml — job runs inline during the request.
        // SMS_FAILURE_RATE=0 — provider always succeeds.
        $response = $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'subscriber_ids' => ['user_a'],
        ]));

        $response->assertStatus(202);

        $this->assertDatabaseHas('notifications', [
            'subscriber_id' => 'user_a',
            'status'        => NotificationStatus::Delivered->value,
        ]);
    }

    public function test_validation_rejects_missing_channel(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        unset($payload['channel']);

        $this->postJson('/api/v1/notifications/bulk', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['channel']);
    }

    public function test_validation_rejects_invalid_priority(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'priority' => 'urgent',
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_validation_rejects_empty_subscriber_list(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', $this->validPayload([
            'subscriber_ids' => [],
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['subscriber_ids']);
    }
}
