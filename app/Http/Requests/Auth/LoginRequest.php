<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(Str::trim((string) $this->input('email')))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->failureKey(), $this->maxFailures())) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->failureKey());

        Log::warning('Login throttled.', [
            'email' => $this->input('email'),
            'ip' => $this->ip(),
        ]);

        throw new ThrottleRequestsException(
            message: 'Too many failed login attempts.',
            headers: ['Retry-After' => (string) $seconds]
        );
    }

    public function recordFailure(): void
    {
        RateLimiter::hit($this->failureKey(), 60);
    }

    public function clearFailures(): void
    {
        RateLimiter::clear($this->failureKey());
    }

    private function failureKey(): string
    {
        return 'login-failures:'.$this->input('email').'|'.$this->ip();
    }

    private function maxFailures(): int
    {
        return (int) config('catalog.rate_limits.login_failures_per_minute', 5);
    }
}
