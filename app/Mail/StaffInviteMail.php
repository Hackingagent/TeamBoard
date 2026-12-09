<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $roleLabels;

    public string $departmentLabels;

    public function __construct(
        public User $user,
        public string $plainCode,
    ) {
        $roleMap = User::availableRoles();
        $this->roleLabels = collect($user->roles ?? ['employee'])
            ->map(fn (string $r): string => $roleMap[$r] ?? ucfirst($r))
            ->implode(', ');

        $this->departmentLabels = $user->departments->pluck('name')->implode(', ') ?: 'Unassigned';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to TeamBoard — Your First Sign-In Code',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-invite',
        );
    }
}

