<?php

namespace App\Mail;

use App\Support\Notices;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Notification 1: the application was received. No personal data beyond the reference.
 */
class ApplicationReceivedMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $reference) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Notices::override('application_received', ['reference' => $this->reference])['subject'] ?? 'استلمنا طلبكِ في برنامج مدارج');
    }

    public function content(): Content
    {
        $override = Notices::override('application_received', ['reference' => $this->reference]);

        return $override ? new Content(text: 'mail.notice-override', with: ['noticeBody' => $override['body']]) : new Content(text: 'mail.application-received');
    }
}
