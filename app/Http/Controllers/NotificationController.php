<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkNotificationRequest;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\IdempotencyService;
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

        $result = DB::transaction(function () use ($request) {
            $batch = NotificationBatch::create([
                'idempotency_key' => $request->idempotencyKey() ?? Str::uuid()->toString(),
                'channel'         => $request->input('channel'),
                'message'         => $request->input('message'),
                'priority'        => $request->input('priority'),
            ]);

            $now = now();
            $rows = array_map(fn (string $id) => [
                'id'            => Str::uuid()->toString(),
                'batch_id'      => $batch->id,
                'subscriber_id' => $id,
                'status'        => 'queued',
                'created_at'    => $now,
                'updated_at'    => $now,
            ], $request->input('subscriber_ids'));

            Notification::insert($rows);

            return [
                'batch_id'     => $batch->id,
                'status'       => 'queued',
                'queued_count' => count($rows),
            ];
        });

        if ($key) {
            $this->idempotency->store($key, $result);
        }

        return response()->json($result, 202);
    }
}
