<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1e293b;max-width:600px;">
    <h2 style="color:#1e3a8a;margin-bottom:12px;">Hello {{ $parentName }},</h2>

    <p>You have a new notification from the <strong>Autism Early Screening Support System (AESS)</strong>:</p>

    <div style="background:#f8fafc;border-left:4px solid #6B8F71;padding:14px 16px;margin:18px 0;border-radius:6px;">
        {{ $notificationMessage }}
    </div>

    @if ($actionUrl)
        <p style="margin:24px 0;">
            <a href="{{ $actionUrl }}"
               style="background-color:#6B8F71;color:#ffffff;padding:12px 22px;text-decoration:none;border-radius:6px;display:inline-block;">
                {{ $actionLabel }}
            </a>
        </p>
    @endif

    <p style="font-size:13px;color:#64748b;">
        This email was sent automatically because you are registered as a parent on AESS.
    </p>

    <p>Regards,<br>AESS Support Team</p>
</div>
