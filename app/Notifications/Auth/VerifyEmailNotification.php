<?php

namespace App\Notifications\Auth;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Email verification link (signed, expires after auth.verification.expire minutes).
 * The link works without a session: it can be opened on any device.
 */
class VerifyEmailNotification extends Notification
{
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
            ->subject(__('mail.verify.subject'))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.verify.intro'))
            ->action(__('mail.verify.action'), $this->verificationUrl($notifiable))
            ->line(__('mail.verify.expiry', ['minutes' => self::expiryMinutes()]))
            ->line(__('mail.verify.ignore'));
    }

    public function verificationUrl(User $notifiable): string
    {
        return URL::temporarySignedRoute(
            'api.v1.auth.verification.verify',
            Carbon::now()->addMinutes(self::expiryMinutes()),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())],
        );
    }

    public static function expiryMinutes(): int
    {
        return config()->integer('auth.verification.expire', 60);
    }
}
