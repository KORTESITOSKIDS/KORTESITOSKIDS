<?php

namespace App\Mail\Workers\WorkerInvitation;

use App\Actions\Workers\SendStaffInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WorkerInvitationMail extends Mailable
{
    public function __construct(
        public readonly string $name,
        public readonly string $role,
        public readonly string $inviter,
        public readonly string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te invitaron al equipo de Kortesitos Kids');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails::Workers.WorkerInvitation.template',
            with: ['hours' => SendStaffInvitation::LINK_HOURS],
        );
    }
}
