<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeAccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $resetUrl,
        public int $expiresMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Boas-vindas ao MEU NEGÓCIO');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome-access',
            with: ['logoUrl' => rtrim(config('app.url'), '/').'/images/logo/email-logo.png'],
        );
    }
}
