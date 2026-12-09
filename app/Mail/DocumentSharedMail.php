<?php

namespace App\Mail;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentSharedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Document $document)
    {
        $this->document->loadMissing(['uploader', 'files']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New Shared Document: {$this->document->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.document-shared',
        );
    }
}

