
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';

// Load Gmail configuration
require_once __DIR__ . '/config.php';


function sendAessEmail(
    $toEmail,
    $toName,
    $subject,
    $htmlBody,
    $altBody = ''
) {

    $mail = new PHPMailer(true);

    // Gmail SMTP settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    $mail->Username = AESS_GMAIL_EMAIL;
    $mail->Password = AESS_GMAIL_APP_PASSWORD;

    // Encryption
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Email settings
    $mail->CharSet = 'UTF-8';

    $mail->setFrom(
        AESS_GMAIL_EMAIL,
        'AESS Support'
    );

    $mail->addAddress($toEmail, $toName);

    // Email content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $htmlBody;
    $mail->AltBody = $altBody;

    // Send email
    $mail->send();

    return true;
}
