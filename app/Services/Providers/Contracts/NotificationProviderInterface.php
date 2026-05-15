<?php

namespace App\Services\Providers\Contracts;

interface NotificationProviderInterface
{
    /**
     * @throws \App\Services\Providers\Exceptions\PermanentProviderException
     * @throws \App\Services\Providers\Exceptions\TransientProviderException
     */
    public function send(string $recipient, string $message): void;
}
