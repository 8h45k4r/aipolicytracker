<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the maintainer that a reader subscribed or downloaded something (App\Support\ActivityAlert). */
class ActivityAlertMail extends Mailable
{
    /** @param  array<string, string>  $fields */
    public function __construct(
        public string $alertSubject,
        public string $heading,
        public array $fields,
        public ?string $adminUrl = null,
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->alertSubject,
            replyTo: $this->replyToAddress && filter_var($this->replyToAddress, FILTER_VALIDATE_EMAIL) ? [new Address($this->replyToAddress)] : [],
        );
    }

    public function content(): Content
    {
        // No unsubscribe line: these go to the maintainer, who turns them off with ACTIVITY_ALERTS.
        return new Content(view: 'emails.site.activity-alert', text: 'emails.site.activity-alert-text', with: ['unsubscribeUrl' => null]);
    }
}
