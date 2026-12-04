<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AccountActivationMail extends Mailable
{
    public function __construct(
        public string $accountName,
        public string $activationUrl,
        public int $expiresInMinutes,
        public string $accountLabel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Aktivasi Akun '.$this->accountLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.account-activation',
            text: 'mail.account-activation-text',
        );
    }
}
