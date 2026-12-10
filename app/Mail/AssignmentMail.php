<?php

namespace App\Mail;

use App\Support\Notices;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Notifications 7 (a new assignment) and 8 (a day before its due date).
 */
class AssignmentMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $title, public readonly string $due, public readonly bool $reminder) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Notices::override(($this->reminder ? 'assignment_reminder' : 'assignment_new'), ['title' => $this->title, 'due' => $this->due])['subject'] ?? (($this->reminder ? 'تذكير بموعد التسليم: ' : 'تكليف جديد: ').$this->title));
    }

    public function content(): Content
    {
        $override = Notices::override(($this->reminder ? 'assignment_reminder' : 'assignment_new'), ['title' => $this->title, 'due' => $this->due]);

        return $override ? new Content(text: 'mail.notice-override', with: ['noticeBody' => $override['body']]) : new Content(text: 'mail.assignment');
    }
}
