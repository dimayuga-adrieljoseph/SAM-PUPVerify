<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HealthController extends Controller
{
    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'server' => (string) config('pupverify.instance_id'),
            'version' => (string) config('pupverify.version'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function health(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
        ];

        if ($this->shouldCheckRedis()) {
            $checks['redis'] = $this->checkRedis();
        }

        $isHealthy = collect($checks)->every(static fn (array $check): bool => $check['status'] === 'ok');

        return response()->json([
            'status' => $isHealthy ? 'ok' : 'degraded',
            'server' => (string) config('pupverify.instance_id'),
            'version' => (string) config('pupverify.version'),
            'environment' => (string) config('app.env'),
            'uploads_disk' => (string) config('pupverify.uploads_disk'),
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $isHealthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

    /**
     * @return array{status: string, latency_ms: float, driver: string, error?: string}
     */
    private function checkDatabase(): array
    {
        $start = microtime(true);
        $driver = (string) config('database.default');

        try {
            DB::select('SELECT 1');

            return [
                'status' => 'ok',
                'driver' => $driver,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'driver' => $driver,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => config('app.debug') ? $exception->getMessage() : 'Database connection failed.',
            ];
        }
    }

    /**
     * @return array{status: string, latency_ms: float, driver: string, error?: string}
     */
    private function checkCache(): array
    {
        $start = microtime(true);
        $driver = (string) config('cache.default');

        try {
            $key = 'pupverify:health:'.config('pupverify.instance_id');
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);

            if ($value !== 'ok') {
                throw new \RuntimeException('Cache readback mismatch.');
            }

            return [
                'status' => 'ok',
                'driver' => $driver,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'driver' => $driver,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => config('app.debug') ? $exception->getMessage() : 'Cache store check failed.',
            ];
        }
    }

    /**
     * @return array{status: string, latency_ms: float, client: string, error?: string}
     */
    private function checkRedis(): array
    {
        $start = microtime(true);
        $client = (string) config('database.redis.client');

        try {
            Redis::connection()->ping();

            return [
                'status' => 'ok',
                'client' => $client,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'client' => $client,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => config('app.debug') ? $exception->getMessage() : 'Redis connection failed.',
            ];
        }
    }

    private function shouldCheckRedis(): bool
    {
        return config('cache.default') === 'redis'
            || config('session.driver') === 'redis'
            || config('queue.default') === 'redis';
    }
}
