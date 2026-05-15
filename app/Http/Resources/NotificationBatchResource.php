<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'batch_id'     => $this->id,
            'channel'      => $this->channel->value,
            'priority'     => $this->priority->value,
            'queued_count' => $this->notifications()->count(),
            'created_at'   => $this->created_at->toIso8601String(),
        ];
    }
}
