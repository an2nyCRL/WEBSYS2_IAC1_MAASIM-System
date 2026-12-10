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
        $this->assertSame(10.0, $capturedOptions['options']['timeout']);
        $this->assertSame(15.0, $capturedOptions['options']['max_duration']);

        $payload = json_decode($capturedOptions['options']['body'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Password reset', $payload['subject']);
        $this->assertSame([
            ['email' => 'recipient@example.com', 'name' => 'Recipient'],
        ], $payload['to']);
        $this->assertSame('<p>Reset your password</p>', $payload['htmlContent']);
    }

    public function test_attachment_payload_preserves_in_memory_and_file_backed_binary_content(): void
    {
        $payload = null;
        $httpClient = new MockHttpClient(
            function (string $method, string $url, array $options) use (&$payload): MockResponse {
                $payload = json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR);

                return new MockResponse(json_encode(['messageId' => '<attachment-message-id>'], JSON_THROW_ON_ERROR), [
                    'http_code' => 201,
                    'response_headers' => ['content-type: application/json'],
                ]);
            },
        );
        $transport = new BrevoTransport('unused-test-credential');
        $reflection = new \ReflectionProperty($transport, 'client');
        $reflection->setValue($transport, $httpClient);
        $content = "\x00\xFF\x80MAASIM attachment\r\n";
        $file = tmpfile();
        $this->assertIsResource($file);

        try {
            fwrite($file, $content);
            fflush($file);
            $email = (new Email)
                ->from('sender@example.com')
                ->to('recipient@example.com')
                ->subject('Attachments')
                ->text('See the attached files.')
                ->attach($content, 'memory.bin', 'application/octet-stream')
                ->attachFromPath(stream_get_meta_data($file)['uri'], 'file.bin', 'application/octet-stream');

            $transport->send($email, Envelope::create($email));

            $this->assertSame([
                ['name' => 'memory.bin', 'content' => $content],
                ['name' => 'file.bin', 'content' => $content],
            ], array_map(fn (array $attachment): array => [
                'name' => $attachment['name'],
                'content' => base64_decode($attachment['content'], true),
            ], $payload['attachment']));
        } finally {
            fclose($file);
        }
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
