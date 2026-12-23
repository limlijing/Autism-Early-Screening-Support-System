<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1e293b;max-width:600px;">
    <h2 style="color:#b83a5c;margin-bottom:12px;">Hello {{ $recipientName }},</h2>

    <p>
        @if ($recipientRole === 'Therapist')
            A therapy appointment has been <strong>{{ strtolower($statusLabel) }}</strong> for your assigned child under the <strong>Autism Early Screening Support System (AESS)</strong>:
        @else
            A therapy appointment has been <strong>{{ strtolower($statusLabel) }}</strong> for your child under the <strong>Autism Early Screening Support System (AESS)</strong>:
        @endif
    </p>

    <div style="background:#fdf0f3;border-left:4px solid #b83a5c;padding:14px 16px;margin:18px 0;border-radius:6px;">
        <p style="margin:0 0 6px;"><strong>Child Name:</strong> {{ $childName }}</p>
        <p style="margin:0 0 6px;"><strong>Therapist:</strong> {{ $therapistName }} ({{ $specialization }})</p>
        <p style="margin:0 0 6px;"><strong>Therapy Type:</strong> {{ $therapyType ?: $specialization }}</p>
        <p style="margin:0 0 6px;"><strong>Date &amp; Time:</strong> {{ $appointmentDateTime }}</p>
        <p style="margin:0 0 6px;"><strong>Location / Link:</strong> {{ $location ?: 'To be confirmed by NGO' }}</p>
        <p style="margin:0 0 6px;"><strong>Status:</strong> {{ $statusLabel }}</p>
        @if ($note)
            <p style="margin:0;"><strong>Notes:</strong> {{ $note }}</p>
        @endif
    </div>

    <p>Regards,<br>AESS NGO Administration Team</p>
</div>
