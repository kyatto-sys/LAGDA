<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// MAIL CLASS: STICKER EXPIRY REMINDER
// The daily message to a student whose sticker is about to run out. It
// starts at 15 days out and repeats each day after that — same sticker,
// same date, one fewer day on the clock — until the last day. Renewing
// moves the expiry out of the window, and that is what ends the series:
// there is no unsubscribe to press, only a renewal to make.
//
// One message per STUDENT, not per sticker: a student with two vehicles
// renewing in the same fortnight should open one mail with both in it,
// not the same reminder twice a day.
//
// The countdown is in the subject as well as the body, because skimming
// a list of mail is how a student decides whether today's is the same
// one they ignored yesterday.
class StickerExpiryReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $studentName;
    public string $srCode;
    public int $daysLeft;
    public bool $lastDay;
    public string $expiresOn;   // "October 31, 2026" — the soonest of them
    public string $expiresDay;  // "Friday"
    /** @var array<int, array{sticker: string, plate: string, label: string, expires: string}> */
    public array $vehicles;

    /**
     * @param array<int, array{sticker: string, plate: string, label: string, expires: string}> $vehicles
     */
    public function __construct(
        string $studentName,
        string $srCode,
        int $daysLeft,
        string $expiresOn,
        string $expiresDay,
        array $vehicles,
    ) {
        $this->studentName = $studentName;
        $this->srCode      = $srCode;
        $this->daysLeft    = $daysLeft;
        $this->lastDay     = $daysLeft <= 1;
        $this->expiresOn   = $expiresOn;
        $this->expiresDay  = $expiresDay;
        $this->vehicles    = $vehicles;
    }

    public function envelope(): Envelope
    {
        $countdown = $this->lastDay
            ? 'Your sticker expires tomorrow'
            : "Your sticker expires in {$this->daysLeft} days";

        // With one sticker to point at, naming it in the subject saves the
        // student opening the mail to find out which one this is.
        $which = count($this->vehicles) === 1
            ? ' (' . $this->vehicles[0]['sticker'] . ')'
            : '';

        return new Envelope(
            subject: "{$countdown}{$which}",
            replyTo: 'lagda.tneu2026@gmail.com',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sticker_expiry_reminder',
            text: 'emails.sticker_expiry_reminder_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
