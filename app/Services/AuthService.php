<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\JWTGuard;

class AuthService
{
    private const UNKNOWN_EMAIL_HASH = '$2y$12$AYDWBPw/NUhvHabhYWk2.eZP9Am1oLmgUVXl4FzutYEYbJChYWAbK';

    public function register(array $attributes): array
    {
        $user = User::query()->create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => $attributes['password'],
        ]);

        event(new Registered($user));

        return $this->issueTokenFor($user);
    }

    public function login(array $credentials, ?string $ipAddress = null): ?array
    {
        $user = User::query()->where('email', $credentials['email'] ?? null)->first();

        $hash = $user?->getAuthPassword() ?? self::UNKNOWN_EMAIL_HASH;

        if (! Hash::check((string) ($credentials['password'] ?? ''), $hash) || $user === null) {
            Log::warning('Failed login attempt.', [
                'email' => $credentials['email'] ?? null,
                'ip' => $ipAddress,
            ]);

            return null;
        }

        return $this->issueTokenFor($user);
    }

    public function logout(): void
    {
        $this->guard()->logout();
    }

    public function refresh(): array
    {
        $guard = $this->guard();

        try {
            $token = $guard->refresh();
        } finally {
            $guard->manager()->setRefreshFlow(false);
        }

        $user = $guard->setToken($token)->user();

        if (! $user instanceof User) {
            $guard->logout();

            throw new AuthenticationException('Token has been revoked. Please log in again.');
        }

        try {
            $user->assertTokenVersion((int) $guard->payload()->get('ver', 0));
        } catch (AuthenticationException $exception) {
            $guard->logout();

            throw $exception;
        }

        return [
            'user' => UserResource::make($user),
            'token' => $this->formatTokenPayload($token),
        ];
    }

    public function changePassword(User $user, string $newPassword): array
    {
        $user->rotatePassword($newPassword);

        if ($this->guard()->getToken() !== null) {
            $this->logout();
        }

        return $this->issueTokenFor($user);
    }

    private function issueTokenFor(User $user): array
    {
        $token = $this->guard()->login($user);

        return [
            'user' => UserResource::make($user),
            'token' => $this->formatTokenPayload($token),
        ];
    }

    private function formatTokenPayload(string $token): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->guard()->factory()->getTTL() * 60,
        ];
    }

    private function guard(): JWTGuard
    {
        return Auth::guard('api');
    }
}
