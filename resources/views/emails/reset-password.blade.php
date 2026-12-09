<div style="font-family:Arial,sans-serif;line-height:1.6;">
    <h2>Password Reset Request</h2>

    <p>Hello {{ $user->name }},</p>

    <p>We received a request to reset your AESS account password.</p>

    <p>
        <a href="{{ $resetUrl }}"
           style="background:#6B8F71;color:white;padding:12px 22px;text-decoration:none;border-radius:6px;">
            Reset My Password
        </a>
    </p>

    <p>This link expires in {{ $expiresInMinutes }} minutes.</p>

    <p>If you did not request this, please ignore this email.</p>

    <p>AESS Support Team</p>
</div>
