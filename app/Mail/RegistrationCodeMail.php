<?php

namespace App\Mail;

use App\Models\RegistrationCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RegistrationCode $registrationCode)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode Registrasi Kos Management',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-code',
        );
    }
}