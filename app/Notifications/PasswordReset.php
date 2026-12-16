<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordReset extends Notification
{
    public function __construct(public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Never build reset links from the request's Host header.
        $base = $notifiable->role === 'superadmin' && config('app.admin_url')
            ? config('app.admin_url')
            : config('app.url');

        return (new MailMessage)->subject('Atur ulang kata sandi DIKABARI POS')
            ->view('auth.reset-email', [
                'link' => rtrim($base, '/').route('password.reset', $this->token, false),
                'minutes' => config('auth.passwords.users.expire'),
            ]);
    }
}
