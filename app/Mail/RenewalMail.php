<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: RENEWAL APPROVED EMAIL
// The one message a renewal exists for: the admin approved it, the
// sticker is good for another year, and the student is told so.
// It has a branch of its own in approve() — the other approval mails
// only fire when a NEW Vehicle row is created ($isNewVehicle), which a
// renewal never does: its vehicle is already on file. It goes to the
// application's GSuite with the account's own email as the floor.
class RenewalMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $studentName;
    public string $srCode;
    public string $plateNumber;
    public string $stickerNumber;
    public string $validUntil;

    public function __construct(string $studentName, string $srCode, string $plateNumber, string $stickerNumber, string $validUntil)
    {
        $this->studentName  = $studentName;
        $this->srCode       = $srCode;
        $this->plateNumber  = $plateNumber;
        $this->stickerNumber = $stickerNumber;
        $this->validUntil   = $validUntil;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Vehicle Has Been Renewed',
            replyTo: 'lagda.tneu2026@gmail.com',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.renewal',
            text: 'emails.renewal_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
