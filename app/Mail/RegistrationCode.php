<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RegistrationCode extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verifikasi email pendaftaran PKBM CSBI');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-code');
    }
}
