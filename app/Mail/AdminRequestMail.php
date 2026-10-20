<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: NEW REQUEST — the admin's heads-up.
//
// Sent the moment a student files a registration, a renewal or an
// additional-vehicle application, so the admin hears about it instead of
// finding out on the next visit to the Verify Documents page.
//
// It carries what the admin needs to judge the request without opening
// it: who it is, what kind it is, the vehicle, how many documents came
// with it, and a link straight to the request.
class AdminRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $requestType;
    public string $studentName;
    public string $srCode;
    public string $vehicleType;
    public string $plateNumber;
    public int $documentCount;
    public string $submittedAt;
    public string $reviewUrl;

    public function __construct(
        string $requestType,
        string $studentName,
        string $srCode,
        string $vehicleType,
        string $plateNumber,
        int $documentCount,
        string $submittedAt,
        string $reviewUrl
    ) {
        $this->requestType = $requestType;
        $this->studentName = $studentName;
        $this->srCode = $srCode;
        $this->vehicleType = $vehicleType;
        $this->plateNumber = $plateNumber;
        $this->documentCount = $documentCount;
        $this->submittedAt = $submittedAt;
        $this->reviewUrl = $reviewUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[' . $this->requestType . '] New request — ' . $this->studentName . ' (' . $this->srCode . ')',
            replyTo: config('mail.from.address'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-request',
            text: 'emails.admin-request_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
