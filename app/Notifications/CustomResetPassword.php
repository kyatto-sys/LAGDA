<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

// NOTIFICATION: CUSTOM RESET PASSWORD
// Ang CUSTOM na bersyon natin ng "forgot password" email (ang default
// ng Laravel ay pinalitan natin sa User model). Ipinapadala ito kapag
// humiling ang estudyante ng password reset — naglalaman ito ng link
// na may token + email. Gumagamit ito ng sariling template
// (emails/reset-password.blade.php) na may SR code sa disenyo.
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
