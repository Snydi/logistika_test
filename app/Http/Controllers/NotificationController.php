<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkNotificationRequest;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\IdempotencyService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function __construct(private readonly IdempotencyService $idempotency) {}

    public function bulk(BulkNotificationRequest $request): JsonResponse
    {
        $key = $request->idempotencyKey();

        if ($key && $cached = $this->idempotency->get($key)) {
            return response()->json($cached);
        }

        try {
            [$result, $notifications] = DB::transaction(function () use ($request) {
                $batch = NotificationBatch::create([
                    'idempotency_key' => $request->idempotencyKey() ?? Str::uuid()->toString(),
                    'channel'         => $request->input('channel'),
                    'message'         => $request->input('message'),
                    'priority'        => $request->input('priority'),
                ]);

                $now = now();
                $ids = array_map(fn () => Str::uuid()->toString(), $request->input('subscriber_ids'));

                $rows = array_map(fn (string $uuid, string $subscriberId) => [
                    'id'            => $uuid,
                    'batch_id'      => $batch->id,
                    'subscriber_id' => $subscriberId,
                    'status'        => 'queued',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ], $ids, $request->input('subscriber_ids'));

                Notification::insert($rows);

                $result = [
                    'batch_id'     => $batch->id,
                    'status'       => 'queued',
                    'queued_count' => count($rows),
                ];

                $notifications = $batch->notifications()->with('batch')->get();

                return [$result, $notifications];
            });
        } catch (UniqueConstraintViolationException) {
            // Two concurrent requests with the same Idempotency-Key both missed Redis.
            // The second one hits the DB unique constraint — return the existing batch.
            $existing = NotificationBatch::where('idempotency_key', $key)->firstOrFail();
            $result = [
                'batch_id'     => $existing->id,
                'status'       => 'queued',
                'queued_count' => $existing->notifications()->count(),
            ];

            if ($key) {
                $this->idempotency->store($key, $result);
            }

            return response()->json($result);
        }

        foreach ($notifications as $notification) {
            SendNotificationJob::dispatchForNotification($notification);
        }

        if ($key) {
            $this->idempotency->store($key, $result);
        }

        return response()->json($result, 202);
    }
}
