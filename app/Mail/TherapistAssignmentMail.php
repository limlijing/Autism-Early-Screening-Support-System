<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TherapistAssignmentMail extends Mailable
{
    public function __construct(
        public string $therapistName,
        public string $specialization,
        public string $childName,
        public string $childGender,
        public string $childAge,
        public string $parentName,
        public string $parentEmail,
        public ?string $latestRisk,
        public ?string $assignmentNote,
        public string $assignedBy,
        public ?string $firstAppointmentSchedule = null,
        public ?string $therapyType = null,
        public ?string $appointmentLocation = null,
        public ?string $appointmentNote = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "AESS Child Assignment & First Therapy Session: {$this->childName}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.therapist-assignment',
            text: 'emails.therapist-assignment-text',
        );
    }
}
