<?php

namespace App\Mail\Workers\AdminInvited;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminInvitedMail extends Mailable
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $inviter,
        public readonly string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Se invitó a un nuevo administrador de Kortesitos Kids');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails::Workers.AdminInvited.template');
    }
}
