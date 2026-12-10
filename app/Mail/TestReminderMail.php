<?php

namespace App\Mail;

use App\Support\Notices;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TestReminderMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $reference) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Notices::override('test_reminder', ['reference' => $this->reference])['subject'] ?? 'تذكير: اختبار الاجتياز في برنامج مدارج');
    }

    public function content(): Content
    {
        $override = Notices::override('test_reminder', ['reference' => $this->reference]);

        return $override ? new Content(text: 'mail.notice-override', with: ['noticeBody' => $override['body']]) : new Content(text: 'mail.test-reminder');
    }
}
