<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * GET /api/health — infra /bug-report. 200 si todo responde, 503 "degraded" si algo falla.
 * Redis solo se chequea si el entorno lo usa (cache, cola o sesión); en local corre sin Redis.
 */
final class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        $services = [
            'app' => true,
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'redis' => $this->checkRedis(),
        ];
        $healthy = ! in_array(false, $services, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'services' => $services,
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkCache(): bool
    {
        try {
            Cache::store()->put('health_check', true, 5);

            return Cache::store()->get('health_check') === true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkRedis(): bool
    {
        $usesRedis = in_array('redis', [
            config('cache.default'), config('queue.default'), config('session.driver'),
        ], true);

        if (! $usesRedis) {
            return true;
        }

        try {
            Redis::connection()->ping();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
