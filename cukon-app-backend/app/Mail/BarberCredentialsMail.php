<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BarberCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $barberName,
        public string $email,
        public string $tempPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Selamat Bergabung — Akun Barber CUKON',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.barber-credentials',
            with: [
                'barberName' => $this->barberName,
                'email' => $this->email,
                'tempPassword' => $this->tempPassword,
            ],
        );
    }
}
