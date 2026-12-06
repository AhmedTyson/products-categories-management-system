<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class PasswordResetService
{
    public function sendResetLink(string $email): void
    {
        Password::broker()->sendResetLink(['email' => $email]);
    }

    public function reset(array $credentials, ?string $ipAddress = null): string
    {
        $status = Password::broker()->reset(
            $credentials,
            function (User $user, string $password): void {
                $user->rotatePassword($password);

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            Log::warning('Password reset attempt failed.', [
                'email' => $credentials['email'] ?? null,
                'status' => $status,
                'ip' => $ipAddress,
            ]);
        }

        return $status;
    }
}
