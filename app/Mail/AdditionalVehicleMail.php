<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: ADDITIONAL VEHICLE EMAIL
// The email template sent when the student's application
// for a SECOND vehicle is approved or rejected by the admin.
// Contents: student name, plate number, and sticker number
// (or '—' when rejected). Has HTML and plain-text versions.
class AdditionalVehicleMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $studentName;
    public string $plateNumber;
    public string $stickerNumber;
    public string $action;

    public function __construct(string $studentName, string $plateNumber, string $stickerNumber, string $action)
    {
        $this->studentName = $studentName;
        $this->plateNumber = $plateNumber;
        $this->stickerNumber = $stickerNumber;
        $this->action = $action;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Additional Vehicle Application ' . ucfirst($this->action),
            replyTo: 'lagda.tneu2026@gmail.com',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.additional-vehicle',
            text: 'emails.additional-vehicle_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
