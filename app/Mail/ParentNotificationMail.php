<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ParentNotificationMail extends Mailable
{
    public function __construct(
        public string $parentName,
        public string $notificationMessage,
        public string $emailSubject = 'New Notification from AESS',
        public ?string $actionUrl = null,
        public string $actionLabel = 'View Notifications',
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->emailSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.parent-notification',
            text: 'emails.parent-notification-text',
        );
    }
}
