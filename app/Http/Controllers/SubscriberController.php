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
    /**
     * @OA\Get(
     *     path="/subscribers/{subscriberId}/notifications",
     *     summary="Get subscriber notification history",
     *     description="Returns paginated delivery history for a subscriber, optionally filtered by status.",
     *     tags={"Subscribers"},
     *     @OA\Parameter(name="subscriberId", in="path", required=true, @OA\Schema(type="string"), example="user_1"),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"queued","sent","delivered","dropped"})),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=20, maximum=100)),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", default=1)),
     *     @OA\Response(
     *         response=200,
     *         description="Paginated notification list",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Notification")),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer"),
     *                 @OA\Property(property="total", type="integer"),
     *                 @OA\Property(property="per_page", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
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
