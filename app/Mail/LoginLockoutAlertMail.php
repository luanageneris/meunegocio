<?php

namespace App\Mail;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginLockoutAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $attemptTimes
     */
    public function __construct(
        public User $user,
        public string $resetUrl,
        public string $token,
        public CarbonInterface $lockedAt,
        public CarbonInterface $expiresAt,
        public int $attemptCount,
        public array $attemptTimes,
        public string $ipAddress,
        public string $location,
        public string $browser,
        public string $userAgent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Alerta de segurança: tentativas de login bloqueadas',
            from: new Address(config('mail.from.address'), config('mail.from.name')),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.login-lockout-alert');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
