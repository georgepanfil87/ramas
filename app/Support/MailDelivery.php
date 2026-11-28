<?php

namespace App\Support;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Mail is sent synchronously (no queue worker, docs/arhitectura.md §2). When the SMTP provider is
 * unreachable or not configured, the user-facing action must still succeed: the failure is reported
 * (logged without addresses, see bootstrap/app.php) and the user can ask for the email again.
 */
final class MailDelivery
{
    /**
     * @param  callable(): mixed  $send
     */
    public static function attempt(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (TransportExceptionInterface $e) {
            report($e);

            return false;
        }
    }
}
