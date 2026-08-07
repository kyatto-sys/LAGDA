<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

// NOTIFICATION: CUSTOM RESET PASSWORD
// Our CUSTOM version of the "forgot password" email (the Laravel
// default is overridden in the User model). It is sent when
// a student requests a password reset — it contains a link
// with token + email. It uses its own template
// (emails/reset-password.blade.php) that features the SR code in the design.
class CustomResetPassword extends Notification
{
    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Reset Your LAGDA Password')
            ->view('emails.reset-password', [
                'url' => $url,
                'srCode' => $notifiable->sr_code ?? $notifiable->email,
                'name' => $notifiable->name,
            ]);
    }
}
