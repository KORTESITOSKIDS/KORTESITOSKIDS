<?php

namespace App\Mail\Auth\VerificationCode;

use App\Actions\Auth\SendVerificationCode;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerificationCodeMail extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de verificación de Kortesitos Kids');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails::Auth.VerificationCode.template',
            with: ['minutes' => SendVerificationCode::EXPIRES_MINUTES],
        );
    }
}
