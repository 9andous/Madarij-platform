<?php

namespace App\Mail;

use App\Support\Notices;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Notifications 17 and 19: the pre or post measurement is open.
 */
class MeasurementOpenedMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Notices::override('measure_'.$this->kind, [])['subject'] ?? ($this->kind === 'pre' ? 'فُتح القياس القبلي في برنامج مدارج' : 'فُتح القياس البعدي في برنامج مدارج'));
    }

    public function content(): Content
    {
        $override = Notices::override('measure_'.$this->kind, []);

        return $override ? new Content(text: 'mail.notice-override', with: ['noticeBody' => $override['body']]) : new Content(text: 'mail.measurement-opened');
    }
}
