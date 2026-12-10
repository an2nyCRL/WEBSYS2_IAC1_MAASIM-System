<?php

namespace App\Mail\Transports;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\HttpTransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractApiTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\HttpClient\ResponseInterface;

class BrevoTransport extends AbstractApiTransport
{
    public function __construct(private readonly ?string $apiKey)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    protected function doSendApi(SentMessage $sentMessage, Email $email, Envelope $envelope): ResponseInterface
    {
        if (! is_string($this->apiKey) || trim($this->apiKey) === '') {
            throw new \RuntimeException('Brevo API key is not configured.');
        }

        $sender = $envelope->getSender();
        $payload = [
            'sender' => $this->addressPayload($sender),
            'to' => $this->addressesPayload($this->getRecipients($email, $envelope)),
            'subject' => (string) $email->getSubject(),
        ];

        $htmlBody = $this->bodyToString($email->getHtmlBody());
        $textBody = $this->bodyToString($email->getTextBody());

        if ($htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }
        if ($textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        if ($email->getCc() !== []) {
            $payload['cc'] = $this->addressesPayload($email->getCc());
        }
        if ($email->getBcc() !== []) {
            $payload['bcc'] = $this->addressesPayload($email->getBcc());
        }
        if ($email->getReplyTo() !== []) {
            $payload['replyTo'] = $this->addressPayload($email->getReplyTo()[0]);
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $content = $attachment->getBody();
            $attachments[] = [
                'name' => $attachment->getFilename() ?? 'attachment',
                'content' => base64_encode($content),
            ];
        }
        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $response = $this->client->request('POST', 'https://api.brevo.com/v3/smtp/email', [
            'timeout' => 10,
            'max_duration' => 15,
            'headers' => [
                'accept' => 'application/json',
                'api-key' => $this->apiKey,
                'content-type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            $detail = $response->getContent(false);
            throw new HttpTransportException(
                'Brevo API request failed: '.$detail,
                $response,
                $statusCode,
            );
        }

        $result = $response->toArray(false);
        if (isset($result['messageId']) && is_string($result['messageId'])) {
            $sentMessage->setMessageId($result['messageId']);
        }

        return $response;
    }

    private function addressPayload(Address $address): array
    {
        $payload = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $payload['name'] = $address->getName();
        }

        return $payload;
    }

    private function addressesPayload(array $addresses): array
    {
        return array_map(
            fn (Address $address): array => $this->addressPayload($address),
            $addresses,
        );
    }

    private function bodyToString(mixed $body): string
    {
        if (is_resource($body)) {
            rewind($body);

            return stream_get_contents($body) ?: '';
        }

        return is_string($body) ? $body : '';
    }
}
