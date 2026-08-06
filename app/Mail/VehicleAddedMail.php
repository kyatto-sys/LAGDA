<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: VEHICLE ADDED EMAIL
// Ang email na ipinapadala sa ESTUDYANTE kapag may bagong sasakyan na
// naidagdag sa kanilang account (sa unang registration na may umiiral
// nang user, o sa bagong sasakyan pagkatapos ng approval).
// Kasama ang sticker number at kung ilan na ang kabuuang sasakyan nila.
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
