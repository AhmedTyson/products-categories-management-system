<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        $this->configureValidationDefaults();
        $this->configureRateLimiting();
    }

    private function configureValidationDefaults(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        File::defaults(function (): File {
            $allowedTypes = config('catalog.media.allowed_types', ['jpg', 'jpeg', 'png', 'webp']);

            return File::image()
                ->types($allowedTypes)
                ->extensions($allowedTypes)
                ->max((int) config('catalog.media.max_kb', 2048))
                ->dimensions(
                    Rule::dimensions()
                        ->maxWidth((int) config('catalog.media.max_width', 4096))
                        ->maxHeight((int) config('catalog.media.max_height', 4096))
                );
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', $this->apiLimiter(...));
        RateLimiter::for('auth-register', $this->registerLimiter(...));
        RateLimiter::for('auth-refresh', $this->refreshLimiter(...));
        RateLimiter::for('auth-login', $this->loginLimiter(...));
        RateLimiter::for('auth-forgot-password', $this->forgotPasswordLimiter(...));
        RateLimiter::for('auth-reset-password', $this->resetPasswordLimiter(...));
    }

    private function apiLimiter(Request $request): Limit
    {
        return Limit::perMinute(
            (int) config('catalog.rate_limits.api_per_minute', 60)
        )->by(
            (string) ($request->user()?->getAuthIdentifier() ?? $request->ip())
        );
    }

    private function registerLimiter(Request $request): Limit
    {
        return Limit::perMinute(
            (int) config('catalog.rate_limits.register_per_minute', 5)
        )->by((string) $request->ip());
    }

    private function refreshLimiter(Request $request): Limit
    {
        return Limit::perMinute(
            (int) config('catalog.rate_limits.refresh_per_minute', 15)
        )->by((string) $request->ip());
    }

    private function loginLimiter(Request $request): array
    {
        $email = $this->emailKey($request);

        return [
            Limit::perHour((int) config('catalog.rate_limits.login_account_per_hour', 100))
                ->by($email === '' ? 'ip:'.$request->ip() : 'email:'.$email),
            Limit::perMinute((int) config('catalog.rate_limits.login_ip_per_minute', 30))
                ->by('ip:'.$request->ip()),
        ];
    }

    private function forgotPasswordLimiter(Request $request): array
    {
        $email = $this->emailKey($request);

        return [
            Limit::perMinutes(
                (int) config('catalog.rate_limits.forgot_email_minutes', 1),
                (int) config('catalog.rate_limits.forgot_email_requests', 1)
            )->by($email.'|'.$request->ip()),
            Limit::perHour((int) config('catalog.rate_limits.forgot_email_per_hour', 5))->by('email:'.$email),
            Limit::perHour((int) config('catalog.rate_limits.forgot_ip_per_hour', 20))->by('ip:'.$request->ip()),
        ];
    }

    private function resetPasswordLimiter(Request $request): Limit
    {
        return Limit::perHour(
            (int) config('catalog.rate_limits.reset_ip_per_hour', 10)
        )->by('ip:'.$request->ip());
    }

    private function emailKey(Request $request): string
    {
        return Str::lower(trim((string) $request->input('email')));
    }
}
