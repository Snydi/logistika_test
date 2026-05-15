<?php

namespace App\Http\Controllers;

use App\Enums\NotificationStatus;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SubscriberController extends Controller
{
    public function notifications(Request $request, string $subscriberId): AnonymousResourceCollection
    {
        $request->validate([
            'status'   => ['sometimes', Rule::enum(NotificationStatus::class)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = (int) $request->input('per_page', 20);

        return NotificationResource::collection($query->paginate($perPage));
    }
}
