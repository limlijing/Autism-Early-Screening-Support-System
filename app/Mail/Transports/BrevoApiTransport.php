<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends Laravel emails via Brevo's HTTPS REST API (port 443).
 * Ideal for cloud hosts like Railway Trial that block outbound SMTP ports (25/465/587).
 */
class BrevoApiTransport extends AbstractTransport
{
    public function __construct(private string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromAddresses = $email->getFrom();
        $from = $fromAddresses[0] ?? null;

        $to = [];
        foreach ($email->getTo() as $recipient) {
            $entry = ['email' => $recipient->getAddress()];
            if ($recipient->getName() !== '') {
                $entry['name'] = $recipient->getName();
            }
            $to[] = $entry;
        }

        $payload = [
            'sender' => [
                'email' => $from ? $from->getAddress() : (string) config('mail.from.address'),
                'name' => ($from && $from->getName() !== '') ? $from->getName() : (string) config('mail.from.name', 'AESS'),
            ],
            'to' => $to,
            'subject' => (string) $email->getSubject(),
        ];

        $htmlBody = $email->getHtmlBody();
        $textBody = $email->getTextBody();

        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }
        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }
        if (!isset($payload['htmlContent']) && !isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Brevo API mail error (' . $response->status() . '): ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
