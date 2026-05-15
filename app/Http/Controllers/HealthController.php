<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [];

        try {
            DB::connection()->getPdo();
            $checks['database'] = 'ok';
        } catch (\Throwable) {
            $checks['database'] = 'unavailable';
        }

        try {
            Cache::store('redis')->put('health_check', true, 5);
            $checks['redis'] = 'ok';
        } catch (\Throwable) {
            $checks['redis'] = 'unavailable';
        }

        $allOk = !in_array('unavailable', $checks, true);

        return response()->json([
            'status' => $allOk ? 'ok' : 'degraded',
            'checks' => $checks,
        ], $allOk ? 200 : 503);
    }
}
