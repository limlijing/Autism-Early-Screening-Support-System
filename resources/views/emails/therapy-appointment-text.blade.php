Hello {{ $recipientName }},

A therapy appointment has been {{ strtolower($statusLabel) }} under the Autism Early Screening Support System (AESS):

Child Name: {{ $childName }}
Therapist: {{ $therapistName }} ({{ $specialization }})
Therapy Type: {{ $therapyType ?: $specialization }}
Date & Time: {{ $appointmentDateTime }}
Location / Link: {{ $location ?: 'To be confirmed by NGO' }}
Status: {{ $statusLabel }}
@if ($note)
Notes: {{ $note }}
@endif

Regards,
AESS NGO Administration Team
