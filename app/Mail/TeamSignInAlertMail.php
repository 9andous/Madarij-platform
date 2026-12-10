<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to a team member at every sign-in, so a sign-in they did not make is
 * noticed (compensating control for the team second factor being off).
 */
class TeamSignInAlertMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $at, public readonly string $account = '') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'دخول جديد إلى حسابكِ في منصة مدارج');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.team-sign-in-alert');
    }
}
