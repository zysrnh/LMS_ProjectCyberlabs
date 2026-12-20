<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StudentPinReset extends Mailable
{
    public function __construct(public readonly string $resetUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Atur ulang PIN siswa LMS CSBI');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.student-pin-reset');
    }
}
