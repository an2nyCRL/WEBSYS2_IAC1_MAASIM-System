<?php

namespace Tests\Unit\Mail;

use App\Mail\Transports\BrevoTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\HttpTransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoTransportTest extends TestCase
{
    public function test_sends_email_payload_to_brevo(): void
    {
        $capturedOptions = null;
        $httpClient = new MockHttpClient(
            function (string $method, string $url, array $options) use (&$capturedOptions): MockResponse {
                $capturedOptions = [
                    'method' => $method,
                    'url' => $url,
                    'options' => $options,
                ];

                return new MockResponse(json_encode(['messageId' => '<brevo-message-id>'], JSON_THROW_ON_ERROR), [
                    'http_code' => 201,
                    'response_headers' => ['content-type: application/json'],
                ]);
            },
        );

        $transport = new BrevoTransport('test-api-key');
        $reflection = new \ReflectionProperty($transport, 'client');
        $reflection->setValue($transport, $httpClient);

        $email = (new Email)
            ->from(new Address('sender@example.com', 'MAASIM'))
            ->to(new Address('recipient@example.com', 'Recipient'))
            ->subject('Password reset')
            ->text('Reset your password')
            ->html('<p>Reset your password</p>');

        $transport->send($email, Envelope::create($email));

        $this->assertSame('POST', $capturedOptions['method']);
        $this->assertSame('https://api.brevo.com/v3/smtp/email', $capturedOptions['url']);
        $this->assertContains('api-key: test-api-key', $capturedOptions['options']['headers']);

        $payload = json_decode($capturedOptions['options']['body'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Password reset', $payload['subject']);
        $this->assertSame([
            ['email' => 'recipient@example.com', 'name' => 'Recipient'],
        ], $payload['to']);
        $this->assertSame('<p>Reset your password</p>', $payload['htmlContent']);
    }

    public function test_throws_when_brevo_rejects_the_request(): void
    {
        $httpClient = new MockHttpClient(new MockResponse(
            json_encode(['message' => 'Invalid API key'], JSON_THROW_ON_ERROR),
            [
                'http_code' => 401,
                'response_headers' => ['content-type: application/json'],
            ],
        ));

        $transport = new BrevoTransport('invalid-api-key');
        $reflection = new \ReflectionProperty($transport, 'client');
        $reflection->setValue($transport, $httpClient);

        $email = (new Email)
            ->from('sender@example.com')
            ->to('recipient@example.com')
            ->subject('Test')
            ->text('Test');

        $this->expectException(HttpTransportException::class);

        $transport->send($email, Envelope::create($email));
    }
}
