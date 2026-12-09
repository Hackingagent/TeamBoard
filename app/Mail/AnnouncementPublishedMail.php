<?php

namespace App\Mail;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnouncementPublishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Announcement $announcement)
    {
        $this->announcement->loadMissing(['author']);
    }

    public function envelope(): Envelope
    {
        $prefix = strtoupper($this->announcement->priority);

        return new Envelope(
            subject: "[{$prefix}] {$this->announcement->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.announcement-published',
        );
    }
}

