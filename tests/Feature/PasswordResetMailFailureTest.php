<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mail_failure_is_reported_without_exposing_account_existence_or_a_server_error(): void
    {
        Exceptions::fake();
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')->andThrow(new \RuntimeException('SMTP unavailable'));

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'If this email matches an active account, check your inbox for a reset link. If it does not arrive, try again later or contact an administrator.');

        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_reset_link_is_still_sent_normally(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_verification_delivery_failure_returns_a_visible_error_instead_of_500(): void
    {
        Exceptions::fake();
        $user = User::factory()->unverified()->create();
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail service unavailable'));

        $this->actingAs($user)->from('/verify-email')->post('/email/verification-notification')
            ->assertRedirect('/verify-email')->assertSessionHasErrors('email');
        $this->withCookie(config('session.cookie'), session()->getId())->get('/verify-email')
            ->assertOk()->assertSee('We could not send the verification email');

        Exceptions::assertReported(\RuntimeException::class);
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
