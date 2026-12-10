<?php

namespace App\Mail;

use App\Support\Notices;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifications 4 and 5: acceptance or apology. The details stay on the
 * status page behind the login.
 */
class ScreeningResultMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $reference, public readonly bool $accepted) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Notices::override(($this->accepted ? 'accepted' : 'regretted'), ['reference' => $this->reference])['subject'] ?? ($this->accepted ? 'قُبلتِ في برنامج مدارج' : 'نتيجة طلبكِ في برنامج مدارج'));
    }

    public function content(): Content
    {
        $override = Notices::override(($this->accepted ? 'accepted' : 'regretted'), ['reference' => $this->reference]);

        return $override ? new Content(text: 'mail.notice-override', with: ['noticeBody' => $override['body']]) : new Content(text: 'mail.screening-result');
    }
}
