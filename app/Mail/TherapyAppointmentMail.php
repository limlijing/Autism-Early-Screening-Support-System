<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TherapyAppointmentMail extends Mailable
{
    public function __construct(
        public string $recipientName,
        public string $recipientRole, // 'Therapist' | 'Parent'
        public string $childName,
        public string $therapistName,
        public string $specialization,
        public string $appointmentDateTime,
        public ?string $location,
        public ?string $note,
        public string $statusLabel = 'Scheduled',
        public ?string $therapyType = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "AESS Therapy Appointment ({$this->statusLabel}): {$this->childName}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.therapy-appointment',
            text: 'emails.therapy-appointment-text',
        );
    }
}
