<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: CREDENTIALS EMAIL
// Ang email na ipinapadala sa BAGONG estudyante kapag na-approve ang
// kanilang registration: naglalaman ito ng kanilang SR CODE at ang
// initial PASSWORD (plate number muna) para makapag-login sila.
// Pagkatapos mag-login, itatakda nila ang sariling password sa setup page.
class CredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $srCode;
    public string $password;
    public string $studentName;

    public function __construct(string $studentName, string $srCode, string $password)
    {
        $this->studentName = $studentName;
        $this->srCode = $srCode;
        $this->password = $password;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your LAGDA Account Credentials',
            replyTo: 'lagda.tneu2026@gmail.com',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credentials',
            text: 'emails.credentials_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
