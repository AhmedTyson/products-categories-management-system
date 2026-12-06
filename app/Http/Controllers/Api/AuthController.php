<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        return ApiResponse::token(
            'User registered successfully.',
            $this->authService->register($request->safe()->only(['name', 'email', 'password'])),
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        $authPayload = $this->authService->login(
            credentials: $request->validated(),
            ipAddress: $request->ip()
        );

        if ($authPayload === null) {
            $request->recordFailure();

            return ApiResponse::error('Invalid credentials.', 401);
        }

        $request->clearFailures();

        return ApiResponse::token('Login successful.', $authPayload);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return ApiResponse::success('Logged out successfully.');
    }

    public function refresh(): JsonResponse
    {
        return ApiResponse::token('Token refreshed successfully.', $this->authService->refresh());
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        return ApiResponse::token('Password changed successfully.', $this->authService->changePassword(
            user: $request->user(),
            newPassword: $request->validated('password')
        ));
    }
}
