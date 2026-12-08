<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SensitiveFileProbeAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $category,
        public string $method,
        public ?string $ipAddress,
        public CarbonInterface $attemptedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Alerta de segurança: tentativa de acesso a arquivo sensível');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.sensitive-file-probe-alert');
    }
}
