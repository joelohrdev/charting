<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\Role;
use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

final class InvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Matches the app's palette; see resources/views/vendor/mail/html/themes. */
    public $theme = 'charting';

    public function __construct(
        public Invitation $invitation,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You\'ve been invited to join '.config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.invitation',
            with: [
                'acceptUrl' => URL::route('invitation.accept', [
                    'token' => $this->invitation->token,
                ]),
                'invitedBy' => $this->invitation->invitedBy->name,
                'expiresAt' => $this->invitation->expires_at,
                'email' => $this->invitation->email,
                'roleLabel' => $this->invitation->role === Role::TEACHER
                    ? 'Instructor'
                    : 'Student nurse',
                'appName' => config('app.name'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
