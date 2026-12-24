<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends Laravel emails via an HTTPS Webhook (e.g., Google Apps Script Web App using MailApp.sendEmail).
 * Works on Railway Trial (port 443) and sends directly from the user's own Gmail to any recipient.
 */
class GmailWebhookTransport extends AbstractTransport
{
    public function __construct(
        private string $webhookUrl,
        private string $secret = '',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->webhookUrl === '') {
            throw new RuntimeException('GMAIL_WEBHOOK_URL is not configured.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $recipients = array_map(fn ($addr) => $addr->getAddress(), $email->getTo());

        $payload = [
            'secret' => $this->secret,
            'to' => implode(',', $recipients),
            'subject' => (string) $email->getSubject(),
            'html' => (string) ($email->getHtmlBody() ?? ''),
            'text' => (string) ($email->getTextBody() ?? ''),
            'fromName' => (string) config('mail.from.name', 'AESS Support System'),
        ];

        $response = Http::withOptions(['allow_redirects' => true])
            ->timeout(20)
            ->post($this->webhookUrl, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Gmail webhook error (' . $response->status() . '): ' . $response->body());
        }

        $json = $response->json();
        if (is_array($json) && isset($json['ok']) && $json['ok'] === false) {
            throw new RuntimeException('Gmail webhook rejected request: ' . ($json['error'] ?? 'Unknown error'));
        }
    }

    public function __toString(): string
    {
        return 'gmail_webhook';
    }
}
