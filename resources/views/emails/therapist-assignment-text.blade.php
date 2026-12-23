Hello {{ $therapistName }},

An autistic child has been assigned to you under the Autism Early Screening Support System (AESS) by NGO Administrator {{ $assignedBy }}.

Child Name: {{ $childName }} ({{ $childGender }}, {{ $childAge }})
Parent / Guardian: {{ $parentName }} ({{ $parentEmail }})
Therapy Specialization: {{ $specialization }}
Latest M-CHAT-R Risk Level: {{ $latestRisk ?: 'No screening yet' }}
@if ($assignmentNote)
Focus Note: {{ $assignmentNote }}
@endif
@if ($firstAppointmentSchedule)

First Therapy Appointment:
Date & Time: {{ $firstAppointmentSchedule }}
Therapy Type: {{ $therapyType ?: $specialization }}
Location / Meeting Link: {{ $appointmentLocation ?: 'To be confirmed by NGO' }}
@if ($appointmentNote)
Session Note: {{ $appointmentNote }}
@endif
@endif

Please coordinate with the NGO administrator and the child's parent to begin therapy sessions and share progress updates.

Regards,
AESS NGO Administration Team
