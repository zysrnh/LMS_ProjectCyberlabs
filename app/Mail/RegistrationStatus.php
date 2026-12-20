<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RegistrationStatus extends Mailable
{
    public function __construct(public readonly bool $approved, public readonly ?string $code = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->approved
            ? 'Kode aktivasi akun siswa PKBM CSBI'
            : 'Pendaftaran siswa PKBM CSBI menunggu persetujuan admin');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-status');
    }
}
