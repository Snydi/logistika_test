<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Services\NotificationSenderService;
use App\Services\Providers\Exceptions\PermanentProviderException;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(public readonly string $notificationId) {}

    public static function dispatchForNotification(Notification $notification): void
    {
        static::dispatch($notification->id)
            ->onQueue($notification->batch->priority->queueName());
    }

    public function retryUntil(): Carbon
    {
        return now()->addHour();
    }

    public function handle(NotificationSenderService $sender): void
    {
        $lock = Cache::lock('notif_processing:' . $this->notificationId, 120);

        if (!$lock->get()) {
            // Another worker instance is already handling this message.
            return;
        }

        try {
            $notification = Notification::with('batch')->findOrFail($this->notificationId);

            // Exactly-once guard: skip if already progressed beyond queued.
            if ($notification->status->isProcessed()) {
                return;
            }

            $notification->increment('attempts');
            $notification->update(['status' => NotificationStatus::Sent]);

            try {
                $sender->send(
                    $notification->batch->channel,
                    $notification->subscriber_id,
                    $notification->batch->message,
                );

                $notification->update(['status' => NotificationStatus::Delivered]);
            } catch (PermanentProviderException $e) {
                $notification->update([
                    'status' => NotificationStatus::Dropped,
                    'error'  => $e->getMessage(),
                ]);

                $this->fail($e);
            }
            // TransientProviderException bubbles up → retried with backoff
        } finally {
            $lock->release();
        }
    }

    public function failed(Throwable $e): void
    {
        Notification::where('id', $this->notificationId)
            ->whereNotIn('status', [NotificationStatus::Delivered->value])
            ->update([
                'status' => NotificationStatus::Dropped,
                'error'  => $e->getMessage(),
            ]);
    }

    public function backoff(): array
    {
        return [10, 30, 60];
    }
}
