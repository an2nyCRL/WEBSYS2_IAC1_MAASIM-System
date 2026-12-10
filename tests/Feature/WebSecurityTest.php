<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WebSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_email_uses_configured_address_instead_of_request_host(): void
    {
        config(['app.url' => 'https://maasim.example.test']);
        Notification::fake();
        $user = User::factory()->create();

        $this->post('http://untrusted.example.test/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->assertSame('https://maasim.example.test/reset-password/'.$notification->token.'?email='.urlencode($user->email), $notification->toMail($user)->actionUrl);

            return true;
        });
    }

    public function test_forwarded_host_cannot_replace_the_reset_email_destination(): void
    {
        config(['app.url' => 'https://maasim.example.test']);
        Notification::fake();
        $user = User::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Host' => 'untrusted.example.test', 'X-Forwarded-Proto' => 'https'])
            ->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->assertSame('maasim.example.test', parse_url($notification->toMail($user)->actionUrl, PHP_URL_HOST));

            return true;
        });
    }

    public function test_verification_email_uses_a_valid_signature_for_the_configured_host(): void
    {
        $this->freezeTime();
        config(['app.url' => 'https://maasim.example.test']);
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $verificationUrl = null;

        $this->actingAs($user)->post('http://untrusted.example.test/email/verification-notification')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$verificationUrl): bool {
            $verificationUrl = $notification->toMail($user)->actionUrl;
            $this->assertSame('https', parse_url($verificationUrl, PHP_URL_SCHEME));
            $this->assertSame('maasim.example.test', parse_url($verificationUrl, PHP_URL_HOST));

            return true;
        });

        $this->get($verificationUrl)->assertRedirect('/dashboard?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[TestWith(['/login'])]
    #[TestWith(['/reset-password/sample-token?email=person@example.test'])]
    #[TestWith(['/missing-page'])]
    #[TestWith(['/api/assets'])]
    public function test_account_and_error_responses_are_not_cacheable_or_frameable_by_other_sites(string $path): void
    {
        $this->withoutVite();

        $response = $this->get($path);

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_private_dashboard_is_not_cacheable(): void
    {
        $this->withoutVite();
        $user = User::factory()->pending()->create();

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_specific_preview_content_policy_is_preserved(): void
    {
        Route::get('/security-preview', fn () => response('preview')->header('Content-Security-Policy', "sandbox; default-src 'none'"));

        $this->get('/security-preview')->assertOk()
            ->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'");
    }
}
