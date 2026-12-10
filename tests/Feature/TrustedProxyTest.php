<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['127.0.0.1'])]
    #[TestWith(['::1'])]
    public function test_login_form_uses_the_public_https_address_from_a_local_proxy(string $proxy): void
    {
        $this->withoutVite();

        $this->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->withHeaders([
                'X-Forwarded-Host' => 'maasim.example.test',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('http://127.0.0.1:8000/login')
            ->assertOk()
            ->assertSee('action="https://maasim.example.test/login"', false);
    }

    public function test_non_local_proxy_headers_cannot_change_the_login_redirect(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.15'])
            ->withHeaders([
                'X-Forwarded-Host' => 'untrusted.example.test',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('http://127.0.0.1:8000/dashboard')
            ->assertRedirect('http://127.0.0.1:8000/login');
    }

    public function test_extra_forwarded_port_and_prefix_do_not_change_the_public_login_address(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-Host' => 'maasim.example.test',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '6666',
                'X-Forwarded-Prefix' => '/untrusted',
            ])
            ->get('http://127.0.0.1:8000/dashboard')
            ->assertRedirect('https://maasim.example.test/login');
    }

    public function test_https_verification_link_remains_valid_through_the_local_proxy(): void
    {
        $this->freezeTime();
        $user = User::factory()->unverified()->create();
        Event::fake([Verified::class]);
        URL::forceRootUrl('https://maasim.example.test');
        URL::forceScheme('https');
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        URL::forceRootUrl(null);
        URL::forceScheme(null);

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-Host' => 'maasim.example.test',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('http://127.0.0.1:8000'.parse_url($verificationUrl, PHP_URL_PATH).'?'.parse_url($verificationUrl, PHP_URL_QUERY))
            ->assertRedirect('/dashboard?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_local_access_still_uses_http_without_proxy_headers(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('http://127.0.0.1:8000/dashboard')
            ->assertRedirect('http://127.0.0.1:8000/login');
    }
}
