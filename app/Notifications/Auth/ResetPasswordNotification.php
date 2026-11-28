<?php

namespace App\Notifications\Auth;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Password reset link. Points to the SPA page /reset-password/{token}?email=…,
 * which posts the new password to /api/v1/auth/password/reset.
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.reset.subject'))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.reset.intro'))
            ->action(__('mail.reset.action'), $this->resetUrl($notifiable))
            ->line(__('mail.reset.expiry', ['minutes' => config()->integer('auth.passwords.users.expire', 60)]))
            ->line(__('mail.reset.ignore'));
    }

    public function resetUrl(User $notifiable): string
    {
        return url('/reset-password/'.$this->token).'?'.http_build_query([
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
