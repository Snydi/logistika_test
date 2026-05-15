<?php

namespace App\Services;

use App\Enums\Channel;
use App\Services\Providers\Contracts\NotificationProviderInterface;
use App\Services\Providers\EmailProvider;
use App\Services\Providers\SmsProvider;

class NotificationSenderService
{
    public function providerFor(Channel $channel): NotificationProviderInterface
    {
        return match ($channel) {
            Channel::Sms   => app(SmsProvider::class),
            Channel::Email => app(EmailProvider::class),
        };
    }

    public function send(Channel $channel, string $recipient, string $message): void
    {
        $this->providerFor($channel)->send($recipient, $message);
    }
}
