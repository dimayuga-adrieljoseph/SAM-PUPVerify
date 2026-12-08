<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class CacheService
{
    private const RESULTS_VERSION_KEY = 'pupverify:results:version';

    private const PUBLIC_ANNOUNCEMENTS_KEY = 'pupverify:announcements:public';

    private const PUBLIC_PROGRAMS_KEY = 'pupverify:programs:public';

    private const DASHBOARD_STATS_KEY = 'pupverify:dashboard:stats';

    private const NOT_FOUND_SENTINEL = '__PUPVERIFY_NOT_FOUND__';

    /**
     * Caches both found results (longer TTL) and negative lookups (short TTL)
     * so repeated invalid lookups do not hammer the primary database.
     *
     * @param  Closure(): (array<string, mixed>|null)  $callback
     * @return array<string, mixed>|null
     */
    public function rememberResultVerification(string $examinationNumber, string $dateOfBirth, Closure $callback): ?array
    {
        $ttl = (int) config('pupverify.cache.result_verification_ttl', 300);
        $notFoundTtl = (int) config('pupverify.cache.result_not_found_ttl', 15);
        $key = $this->resultVerificationKey($examinationNumber, $dateOfBirth);

        try {
            $cached = Cache::get($key);

            if ($cached === self::NOT_FOUND_SENTINEL) {
                return null;
            }

            if (is_array($cached)) {
                return $cached;
            }

            $fresh = $callback();

            if ($fresh === null) {
                if ($notFoundTtl > 0) {
                    Cache::put($key, self::NOT_FOUND_SENTINEL, now()->addSeconds($notFoundTtl));
                }

                return null;
            }

            Cache::put($key, $fresh, now()->addSeconds($ttl));

            return $fresh;
        } catch (Throwable $exception) {
            Log::warning('Cache read/write failed; falling back to direct query.', [
                'key' => $key,
                'error' => $exception->getMessage(),
            ]);

            return $callback();
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberPublicAnnouncements(Closure $callback): mixed
    {
        $ttl = (int) config('pupverify.cache.announcements_ttl', 300);

        return $this->safeRemember(self::PUBLIC_ANNOUNCEMENTS_KEY, $ttl, $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberPublicPrograms(Closure $callback): mixed
    {
        $ttl = (int) config('pupverify.cache.programs_ttl', 600);

        return $this->safeRemember(self::PUBLIC_PROGRAMS_KEY, $ttl, $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberDashboardStats(Closure $callback): mixed
    {
        $ttl = (int) config('pupverify.cache.dashboard_stats_ttl', 60);

        return $this->safeRemember(self::DASHBOARD_STATS_KEY, $ttl, $callback);
    }

    public function forgetApplicantResult(string $examinationNumber, string $dateOfBirth): void
    {
        try {
            Cache::forget($this->resultVerificationKey($examinationNumber, $dateOfBirth));
        } catch (Throwable $exception) {
            Log::warning('Cache forget failed for applicant result.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function invalidateAllResults(): void
    {
        try {
            Cache::add(self::RESULTS_VERSION_KEY, 1);
            $incremented = Cache::increment(self::RESULTS_VERSION_KEY);

            if ($incremented === false) {
                $current = (int) Cache::get(self::RESULTS_VERSION_KEY, 1);
                Cache::forever(self::RESULTS_VERSION_KEY, $current + 1);
            }
        } catch (Throwable $exception) {
            Log::warning('Cache version bump failed for results.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function invalidateAnnouncements(): void
    {
        $this->safeForget(self::PUBLIC_ANNOUNCEMENTS_KEY);
    }

    public function invalidatePrograms(): void
    {
        $this->safeForget(self::PUBLIC_PROGRAMS_KEY);
        $this->invalidateAllResults();
    }

    public function invalidateDashboardStats(): void
    {
        $this->safeForget(self::DASHBOARD_STATS_KEY);
    }

    private function resultVerificationKey(string $examinationNumber, string $dateOfBirth): string
    {
        $version = $this->resultsVersion();
        $normalizedExamNo = strtolower(trim($examinationNumber));
        $normalizedDob = trim($dateOfBirth);
        $hash = hash('sha256', $normalizedExamNo.'|'.$normalizedDob);

        return sprintf('pupverify:results:v%d:%s', $version, $hash);
    }

    private function resultsVersion(): int
    {
        try {
            return (int) Cache::get(self::RESULTS_VERSION_KEY, 1);
        } catch (Throwable) {
            return 1;
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function safeRemember(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        try {
            return Cache::remember($key, now()->addSeconds($ttlSeconds), $callback);
        } catch (Throwable $exception) {
            Log::warning('Cache read/write failed; falling back to direct query.', [
                'key' => $key,
                'error' => $exception->getMessage(),
            ]);

            return $callback();
        }
    }

    private function safeForget(string $key): void
    {
        try {
            Cache::forget($key);
        } catch (Throwable $exception) {
            Log::warning('Cache forget failed.', [
                'key' => $key,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
