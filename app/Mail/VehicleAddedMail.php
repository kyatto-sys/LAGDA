<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VehicleAddedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $studentName;
    public string $srCode;
    public string $plateNumber;
    public string $stickerNumber;
    public int $vehicleCount;

    public function __construct(string $studentName, string $srCode, string $plateNumber, string $stickerNumber, int $vehicleCount)
    {
        $this->studentName = $studentName;
        $this->srCode = $srCode;
        $this->plateNumber = $plateNumber;
        $this->stickerNumber = $stickerNumber;
        $this->vehicleCount = $vehicleCount;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Vehicle Added to Your LAGDA Account',
            replyTo: 'lagda.tneu2026@gmail.com',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vehicle-added',
            text: 'emails.vehicle-added_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
