<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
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
//
// QUEUED, NOT SENT IN LINE. The student's own submission used to wait for
// every admin SMTP session to finish before the "Submitted!" page even
// appeared — seconds of dead air per admin, every filing. Now this mail
// lands in the database queue and a cron on the server (queue:work
// --stop-when-empty, every minute) delivers it within the minute. On the
// test runs the queue connection is sync, so nothing changes there.
class AdminRequestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Three passes before the mail park is declared a failure. */
    public int $tries = 3;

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
