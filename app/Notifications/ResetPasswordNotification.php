<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Throwable;

#[Tries(3)]
#[Backoff(10, 60, 300)]
#[DeleteWhenMissingModels]
class ResetPasswordNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $baseUrl = Str::finish((string) config('app.frontend_url', config('app.url')), '/');
        $resetUrl = Uri::of($baseUrl.'reset-password')
            ->withQuery([
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ])
            ->value();

        $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 15);

        return (new MailMessage)
            ->subject('Reset Password Notification - '.config('app.name'))
            ->greeting('Hello '.$notifiable->name.',')
            ->line('You are receiving this email because we received a password reset request for your account.')
            ->action('Reset Password', $resetUrl)
            ->line("This password reset link will expire in {$expireMinutes} minutes.")
            ->line('If you did not request a password reset, no further action is required.');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Failed to send password reset notification.', [
            'error' => $exception->getMessage(),
        ]);
    }
}
