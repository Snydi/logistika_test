<?php

namespace App\Enums;

enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing     = 'marketing';

    public function queueName(): string
    {
        return match($this) {
            self::Transactional => 'notifications_transactional',
            self::Marketing     => 'notifications_marketing',
        };
    }

    public function messagePriority(): int
    {
        return match($this) {
            self::Transactional => 10,
            self::Marketing     => 1,
        };
    }
}
