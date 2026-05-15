<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /**
     * @OA\Get(
     *     path="/health",
     *     summary="Service health check",
     *     description="Returns the health status of the service and its dependencies.",
     *     tags={"System"},
     *     @OA\Response(
     *         response=200,
     *         description="All dependencies healthy",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="ok"),
     *             @OA\Property(property="checks", type="object",
     *                 @OA\Property(property="database", type="string", example="ok"),
     *                 @OA\Property(property="redis", type="string", example="ok")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=503, description="One or more dependencies unavailable")
     * )
     */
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
