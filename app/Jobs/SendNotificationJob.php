<?php

namespace App\Jobs;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public int $backoff = 10;

    public function __construct(public readonly string $notificationId) {}

    public static function dispatchForNotification(Notification $notification): void
    {
        $priority = $notification->batch->priority;

        static::dispatch($notification->id)
            ->onQueue($priority->queueName());
    }

    public function handle(): void
    {
        // Implemented in Commit 5
    }

    public function backoff(): array
    {
        return [10, 30, 60];
    }
}
