<?php

namespace App\Http\Requests;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel'          => ['required', Rule::enum(Channel::class)],
            'message'          => ['required', 'string', 'max:10000'],
            'priority'         => ['required', Rule::enum(Priority::class)],
            'subscriber_ids'   => ['required', 'array', 'min:1', 'max:10000'],
            'subscriber_ids.*' => ['required', 'string', 'max:255'],
        ];
    }

    public function idempotencyKey(): ?string
    {
        return $this->header('Idempotency-Key');
    }
}
