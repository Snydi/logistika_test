<?php

namespace App\Services\Providers;

use App\Services\Providers\Contracts\NotificationProviderInterface;
use App\Services\Providers\Exceptions\PermanentProviderException;
use App\Services\Providers\Exceptions\TransientProviderException;

class EmailProvider implements NotificationProviderInterface
{
    public function send(string $recipient, string $message): void
    {
        if (str_starts_with($recipient, 'invalid_')) {
            throw new PermanentProviderException("Invalid email address: {$recipient}");
        }

        $failureRate = (float) config('services.email_failure_rate', 0.1);

        if ((mt_rand() / mt_getrandmax()) < $failureRate) {
            throw new TransientProviderException('Email gateway temporarily unavailable');
        }
    }
}
