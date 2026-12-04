<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StudentAccountActivationMail extends Mailable
{
    public function __construct(
        public string $studentName,
        public string $activationUrl,
        public int $expiresInMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Aktivasi Akun Mahasiswa Magang',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.student-account-activation',
            text: 'mail.student-account-activation-text',
        );
    }
}
