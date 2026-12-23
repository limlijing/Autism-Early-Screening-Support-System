<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1e293b;max-width:600px;">
    <h2 style="color:#b83a5c;margin-bottom:12px;">Hello {{ $therapistName }},</h2>

    <p>An autistic child has been assigned to you under the <strong>Autism Early Screening Support System (AESS)</strong> by NGO Administrator <strong>{{ $assignedBy }}</strong>.</p>

    <div style="background:#fdf0f3;border-left:4px solid #b83a5c;padding:14px 16px;margin:18px 0;border-radius:6px;">
        <p style="margin:0 0 6px;"><strong>Child Name:</strong> {{ $childName }} ({{ $childGender }}, {{ $childAge }})</p>
        <p style="margin:0 0 6px;"><strong>Parent / Guardian:</strong> {{ $parentName }} ({{ $parentEmail }})</p>
        <p style="margin:0 0 6px;"><strong>Therapy Specialization:</strong> {{ $specialization }}</p>
        <p style="margin:0 0 6px;"><strong>Latest M-CHAT-R Risk Level:</strong> {{ $latestRisk ?: 'No screening yet' }}</p>
        @if ($assignmentNote)
            <p style="margin:0;"><strong>Focus Note:</strong> {{ $assignmentNote }}</p>
        @endif
    </div>

    @if ($firstAppointmentSchedule)
        <div style="background:#f8fafc;border-left:4px solid #1e293b;padding:14px 16px;margin:18px 0;border-radius:6px;">
            <p style="margin:0 0 8px;font-weight:bold;color:#1e293b;">First Therapy Appointment</p>
            <p style="margin:0 0 6px;"><strong>Date &amp; Time:</strong> {{ $firstAppointmentSchedule }}</p>
            <p style="margin:0 0 6px;"><strong>Therapy Type:</strong> {{ $therapyType ?: $specialization }}</p>
            <p style="margin:0 0 6px;"><strong>Location / Meeting Link:</strong> {{ $appointmentLocation ?: 'To be confirmed by NGO' }}</p>
            @if ($appointmentNote)
                <p style="margin:0;"><strong>Session Note:</strong> {{ $appointmentNote }}</p>
            @endif
        </div>
    @endif

    <p>Please coordinate with the NGO administrator and the child's parent to begin therapy sessions and share progress updates.</p>

    <p>Regards,<br>AESS NGO Administration Team</p>
</div>
