<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoginCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'رمز الدخول إلى منصة مدارج');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.login-code', with: [
            'minutes' => (int) config('madarij.auth.code_ttl_minutes'),
        ]);
    }
}
