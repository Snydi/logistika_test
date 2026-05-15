<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'batch_id'      => $this->batch_id,
            'subscriber_id' => $this->subscriber_id,
            'status'        => $this->status->value,
            'error'         => $this->error,
            'attempts'      => $this->attempts,
            'created_at'    => $this->created_at->toIso8601String(),
            'updated_at'    => $this->updated_at->toIso8601String(),
        ];
    }
}
