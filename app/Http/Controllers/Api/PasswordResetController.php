<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService
    ) {}

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->sendResetLink($request->validated('email'));

        return ApiResponse::success('If an account exists for that email address, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->passwordResetService->reset(
            credentials: $request->validated(),
            ipAddress: $request->ip()
        );

        return match ($status) {
            Password::PASSWORD_RESET => ApiResponse::success(__($status)),
            Password::RESET_THROTTLED => ApiResponse::error('Too many password reset attempts. Please try again later.', 429),
            default => ApiResponse::error('Invalid or expired password reset token.', 422),
        };
    }
}
