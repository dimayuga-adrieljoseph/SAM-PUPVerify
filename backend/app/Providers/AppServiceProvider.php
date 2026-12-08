<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();
        Model::preventLazyLoading(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('public-results-check', function (Request $request): array {
            $rawExamNumber = $request->input('examination_number', '');
            $examNumber = is_scalar($rawExamNumber) ? strtolower(trim((string) $rawExamNumber)) : '';
            $ip = (string) $request->ip();

            $limits = [
                Limit::perMinute((int) config('pupverify.rate_limits.results_check_per_ip', 15))
                    ->by('ip:'.$ip),
            ];

            if ($examNumber !== '') {
                $limits[] = Limit::perMinute((int) config('pupverify.rate_limits.results_check_per_exam_no', 5))
                    ->by('exam:'.$examNumber.'|'.$ip);
            }

            return $limits;
        });

        RateLimiter::for('auth-login', function (Request $request): array {
            $rawEmail = $request->input('email', '');
            $email = is_scalar($rawEmail) ? strtolower(trim((string) $rawEmail)) : '';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute((int) config('pupverify.rate_limits.auth_login_per_email', 5))
                    ->by('login:'.$email.'|'.$ip),
                Limit::perMinute((int) config('pupverify.rate_limits.auth_login_per_ip', 20))
                    ->by('login-ip:'.$ip),
            ];
        });

        RateLimiter::for('public-api', function (Request $request): Limit {
            return Limit::perMinute((int) config('pupverify.rate_limits.public_api_per_ip', 60))
                ->by('public:'.$request->ip());
        });

        RateLimiter::for('admin-api', function (Request $request): Limit {
            $key = $request->user()?->getKey() ?? $request->ip();

            return Limit::perMinute((int) config('pupverify.rate_limits.admin_api_per_user', 120))
                ->by('admin:'.$key);
        });

        RateLimiter::for('admin-import', function (Request $request): Limit {
            $key = $request->user()?->getKey() ?? $request->ip();

            return Limit::perMinute((int) config('pupverify.rate_limits.admin_import_per_user', 10))
                ->by('admin-import:'.$key);
        });
    }
}
