<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class IdempotencyService
{
    private const TTL_SECONDS = 86400;
    private const KEY_PREFIX  = 'idempotency:';

    public function get(string $key): ?array
    {
        return Cache::get(self::KEY_PREFIX . $key);
    }

    public function store(string $key, array $response): void
    {
        Cache::put(self::KEY_PREFIX . $key, $response, self::TTL_SECONDS);
    }
}
