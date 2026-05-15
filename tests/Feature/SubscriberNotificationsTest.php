<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubscriberNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function createNotificationFor(
        string $subscriberId,
        NotificationStatus $status = NotificationStatus::Queued,
        string $channel = 'sms',
    ): Notification {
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
            'status'        => $status,
        ]);
    }

    public function test_returns_notification_history_for_subscriber(): void
    {
        $this->createNotificationFor('sub_1');
        $this->createNotificationFor('sub_1', NotificationStatus::Delivered);
        $this->createNotificationFor('sub_2');

        $response = $this->getJson('/api/v1/subscribers/sub_1/notifications');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'batch_id', 'subscriber_id', 'status', 'created_at']],
                'meta' => ['current_page', 'total', 'per_page'],
            ]);
    }

    public function test_returns_empty_list_for_unknown_subscriber(): void
    {
        $response = $this->getJson('/api/v1/subscribers/does_not_exist/notifications');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_filters_by_status(): void
    {
        $this->createNotificationFor('sub_1', NotificationStatus::Delivered);
        $this->createNotificationFor('sub_1', NotificationStatus::Delivered);
        $this->createNotificationFor('sub_1', NotificationStatus::Dropped);
        $this->createNotificationFor('sub_1', NotificationStatus::Queued);

        $response = $this->getJson('/api/v1/subscribers/sub_1/notifications?status=delivered');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        foreach ($response->json('data') as $item) {
            $this->assertEquals('delivered', $item['status']);
        }
    }

    public function test_rejects_invalid_status_filter(): void
    {
        $this->getJson('/api/v1/subscribers/sub_1/notifications?status=unknown')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_pagination_respects_per_page_parameter(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->createNotificationFor('sub_1');
        }

        $response = $this->getJson('/api/v1/subscribers/sub_1/notifications?per_page=2');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_notifications_are_ordered_newest_first(): void
    {
        $first = $this->createNotificationFor('sub_1');
        $this->travel(1)->seconds();
        $second = $this->createNotificationFor('sub_1');

        $response = $this->getJson('/api/v1/subscribers/sub_1/notifications');

        $ids = array_column($response->json('data'), 'id');
        $this->assertEquals($second->id, $ids[0]);
        $this->assertEquals($first->id, $ids[1]);
    }

    public function test_does_not_return_other_subscribers_notifications(): void
    {
        $this->createNotificationFor('sub_1');
        $this->createNotificationFor('sub_2');

        $response = $this->getJson('/api/v1/subscribers/sub_1/notifications');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $subscriberIds = array_column($response->json('data'), 'subscriber_id');
        $this->assertNotContains('sub_2', $subscriberIds);
    }
}
