<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IdentityBoundaryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('invalidCurrentPasswords')]
    public function test_changing_profile_email_requires_the_current_password(mixed $password): void
    {
        $user = User::factory()->apiDeveloper()->create();
        $user->createToken('Keep access', ['assets:read']);

        $this->actingAs($user)->patchJson('/profile', [
            'name' => $user->name,
            'email' => 'changed@example.test',
            'current_password' => $password,
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame(1, $user->tokens()->count());
    }

    public static function invalidCurrentPasswords(): array
    {
        return ['missing' => [null], 'incorrect' => ['incorrect'], 'array' => [['password']]];
    }

    public function test_a_name_change_keeps_access_and_does_not_require_a_password(): void
    {
        $user = User::factory()->apiDeveloper()->create();
        $user->createToken('Keep access', ['assets:read']);

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_confirmed_email_change_revokes_old_access_and_keeps_the_current_session(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->apiDeveloper()->create(['email' => 'old-address@example.test']);
        $other = User::factory()->create();
        $user->createToken('Old integration', ['assets:read']);
        $other->createToken('Unchanged integration', ['assets:read']);
        Password::createToken($user);
        $this->persistSession($user, 'old-email-device');
        $this->persistSession($other, 'unrelated-device');
        $rememberToken = $user->remember_token;
        $this->actingAs($user)->withSession(['password_hash_web' => $user->password]);

        $this->patch('/profile', [
            'name' => $user->name,
            'email' => 'NEW-ADDRESS@EXAMPLE.TEST',
            'current_password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertSame('new-address@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNotSame($rememberToken, $user->fresh()->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, $other->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'old-email-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'unrelated-device']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old-address@example.test']);
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_earlier_reset_link_cannot_replace_a_manually_changed_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'NewPassword!2026',
            'password_confirmation' => 'NewPassword!2026',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'OldLinkOverride!2026',
            'password_confirmation' => 'OldLinkOverride!2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('NewPassword!2026', $user->fresh()->password));
    }

    public function test_an_admin_password_change_invalidates_an_earlier_reset_link(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->actingAs($admin)->patch('/users/'.$user->id, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'pending',
            'is_active' => true,
            'password' => 'ChangedByAdmin!2026',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(Password::tokenExists($user->fresh(), $token));
        $this->assertTrue(Hash::check('ChangedByAdmin!2026', $user->fresh()->password));
    }

    public function test_an_old_reset_link_cannot_take_over_a_reused_email_after_admin_edit(): void
    {
        $admin = User::factory()->admin()->create();
        $previousOwner = User::factory()->create(['email' => 'reused@example.test']);
        $token = Password::createToken($previousOwner);
        $this->actingAs($admin)->patch('/users/'.$previousOwner->id, [
            'name' => $previousOwner->name,
            'email' => 'moved@example.test',
            'role' => 'pending',
            'is_active' => true,
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $newOwner = User::factory()->create(['email' => 'reused@example.test']);

        $this->post('/reset-password', [
            'email' => $newOwner->email,
            'token' => $token,
            'password' => 'NotTheirPassword!2026',
            'password_confirmation' => 'NotTheirPassword!2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $newOwner->fresh()->password));
    }

    public function test_an_old_reset_link_cannot_take_over_a_reused_email_after_account_deletion(): void
    {
        $previousOwner = User::factory()->create(['email' => 'reused@example.test']);
        $token = Password::createToken($previousOwner);
        $this->actingAs($previousOwner)->delete('/profile', ['password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/');
        $newOwner = User::factory()->create(['email' => 'reused@example.test']);

        $this->post('/reset-password', [
            'email' => $newOwner->email,
            'token' => $token,
            'password' => 'NotTheirPassword!2026',
            'password_confirmation' => 'NotTheirPassword!2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $newOwner->fresh()->password));
    }

    public function test_login_accepts_mixed_case_email(): void
    {
        $user = User::factory()->create(['email' => 'person@example.test']);

        $this->post('/login', ['email' => 'Person@Example.Test', 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_normalizes_email_and_keeps_the_pending_role(): void
    {
        $this->post('/register', [
            'name' => 'New Person',
            'email' => 'Person@Example.Test',
            'password' => 'GoodPassword!2026',
            'password_confirmation' => 'GoodPassword!2026',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'person@example.test', 'role' => 'pending']);
    }

    public function test_recovery_returns_the_same_message_for_known_unknown_and_throttled_addresses(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'person@example.test']);

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'Person@Example.Test']);
        $known->assertSessionHasNoErrors()->assertRedirect('/forgot-password');
        $message = session('status');
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertSessionHasNoErrors()->assertSessionHas('status', $message);
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()->assertSessionHas('status', $message);

        $this->assertNotEmpty($message);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertCount(1);
    }

    public function test_inactive_accounts_do_not_receive_reset_messages(): void
    {
        Notification::fake();
        $user = User::factory()->inactive()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_reset_accepts_mixed_case_email(): void
    {
        $user = User::factory()->create(['email' => 'person@example.test']);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'email' => 'Person@Example.Test',
            'token' => $token,
            'password' => 'ResetPassword!2026',
            'password_confirmation' => 'ResetPassword!2026',
        ])->assertSessionHasNoErrors()->assertRedirect('/login');

        $this->assertTrue(Hash::check('ResetPassword!2026', $user->fresh()->password));
    }

    public function test_invalid_reset_links_do_not_disclose_whether_an_account_exists(): void
    {
        $user = User::factory()->create();
        $data = [
            'token' => 'invalid-token',
            'password' => 'NoChange!2026',
            'password_confirmation' => 'NoChange!2026',
        ];

        $this->post('/reset-password', ['email' => $user->email, ...$data])
            ->assertSessionHasErrors(['email' => __(Password::INVALID_TOKEN)]);
        $this->post('/reset-password', ['email' => 'unknown@example.test', ...$data])
            ->assertSessionHasErrors(['email' => __(Password::INVALID_TOKEN)]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_registration_accepts_the_full_bcrypt_boundary_without_losing_the_password_tail(): void
    {
        $password = str_repeat('x', 71).'y';

        $this->post('/register', [
            'name' => 'Long Password',
            'email' => 'long-password@example.test',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $user = User::where('email', 'long-password@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertFalse(Hash::check(str_repeat('x', 71).'z', $user->password));
    }

    #[DataProvider('invalidNewPasswords')]
    public function test_registration_rejects_passwords_that_bcrypt_cannot_preserve_safely(mixed $password): void
    {
        $this->postJson('/register', [
            'name' => 'Bad Password',
            'email' => 'invalid-password@example.test',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'invalid-password@example.test']);
    }

    public static function invalidNewPasswords(): array
    {
        return [
            'embedded null' => ["valid-prefix\0suffix"],
            'too many bytes' => [str_repeat('a', 73)],
            'multibyte characters' => [str_repeat('é', 37)],
            'array' => [['not', 'a', 'password']],
        ];
    }

    public function test_an_admin_cannot_set_a_password_containing_null(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/users', [
            'name' => 'Bad Password',
            'email' => 'invalid-password@example.test',
            'role' => 'pending',
            'is_active' => true,
            'password' => "valid-prefix\0suffix",
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'invalid-password@example.test']);
    }

    public function test_a_password_change_rejects_null_without_changing_the_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson('/password', [
            'current_password' => 'password',
            'password' => "valid-prefix\0suffix",
            'password_confirmation' => "valid-prefix\0suffix",
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_password_reset_rejects_null_without_changing_the_account(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => "valid-prefix\0suffix",
            'password_confirmation' => "valid-prefix\0suffix",
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    #[DataProvider('publicAuthenticationLimits')]
    public function test_public_authentication_posts_are_rate_limited_by_ip(string $path, int $limit): void
    {
        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->postJson($path, [])->assertUnprocessable();
        }

        $this->postJson($path, [])->assertTooManyRequests()->assertHeader('Retry-After');

        $this->assertDatabaseCount('users', 0);
    }

    public static function publicAuthenticationLimits(): array
    {
        return [
            'registration' => ['/register', 10],
            'recovery' => ['/forgot-password', 5],
            'reset' => ['/reset-password', 10],
            'login spray' => ['/login', 60],
        ];
    }

    public function test_authenticated_password_confirmation_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/confirm-password', [])->assertUnprocessable();
        }

        $this->postJson('/confirm-password', [])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    private function persistSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'payload' => base64_encode('{}'),
            'last_activity' => now()->timestamp,
        ]);
    }
}
