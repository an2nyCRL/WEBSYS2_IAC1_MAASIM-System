<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mail_failure_shows_a_friendly_error_instead_of_a_server_error(): void
    {
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')->andThrow(new \RuntimeException('SMTP unavailable'));

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');
    }

    public function test_reset_link_is_still_sent_normally(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }
}
