<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: REQUEST RECEIVED — the student's receipt.
//
// The student already saw the "Submitted!" screen the moment they filed;
// this is the same receipt in their G-Suite inbox — what we received,
// when it landed, and what happens next (the admin verifies the
// documents, and the approval mail carries the account details).
//
// QUEUED like the admin copy: a notification is a courtesy, not a gate,
// and the cron flushes the queue every minute.
class StudentRequestReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Three passes before the receipt is declared a failure. */
    public int $tries = 3;

    public string $requestType;
    public string $studentName;
    public string $srCode;
    public string $submittedAt;

    public function __construct(
        string $requestType,
        string $studentName,
        string $srCode,
        string $submittedAt
    ) {
        $this->requestType = $requestType;
        $this->studentName = $studentName;
        $this->srCode = $srCode;
        $this->submittedAt = $submittedAt;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We received your ' . $this->requestType . ' request',
            replyTo: config('mail.from.address'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.request-received',
            text: 'emails.request-received_plain',
            // The "My Vehicle" link the receipt points at; computed here so
            // every caller shares the same route plumbing.
            with: ['dashboardUrl' => route('dashboard')],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
