<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Plain-text copy of a public request, sent to the office. */
class NewPublicRequest extends Mailable
{
    use Queueable;

    /** @param array<string, string|int> $lines */
    public function __construct(public string $heading, public array $lines, public ?string $replyToEmail = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[maurisafe.com] '.$this->heading,
            replyTo: $this->replyToEmail ? [new Address($this->replyToEmail)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.public-request');
    }
}
