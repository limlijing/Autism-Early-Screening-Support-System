<div style="font-family:Arial,sans-serif;line-height:1.6;">
    <h2>Welcome to AESS, {{ $user->name }}!</h2>

    <p>Thank you for creating an account with the Autism Early Screening Support System.</p>

    <p>Please click below to verify your email address.</p>

    <p style="margin:25px 0;">
        <a href="{{ $verificationUrl }}"
           style="background-color:#6B8F71;color:white;padding:12px 22px;text-decoration:none;border-radius:6px;">
            Verify My Email
        </a>
    </p>

    <p>This verification link expires in 24 hours.</p>

    <p>If you did not create this account, you can ignore this email.</p>

    <p>Regards,<br>AESS Support Team</p>
</div>
