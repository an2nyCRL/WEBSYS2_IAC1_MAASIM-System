<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_revokes_old_access_but_preserves_the_current_session(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->apiDeveloper()->create();
        $otherUser = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $user->createToken('Existing integration', ['assets:read']);
        $otherUser->createToken('Other user integration', ['assets:read']);
        $this->persistSession($user, 'other-device');
        $this->persistSession($otherUser, 'another-users-session');

        $this->actingAs($user)->withSession(['password_hash_web' => $user->password]);
        $previousSessionId = session()->getId();

        $this->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'NewPassword!2026',
            'password_confirmation' => 'NewPassword!2026',
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertTrue(Hash::check('NewPassword!2026', $user->fresh()->password));
        $this->assertNotSame($oldRememberToken, $user->fresh()->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, $otherUser->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $currentSessionId = session()->getId();
        $this->assertNotSame($previousSessionId, $currentSessionId);
        $this->assertDatabaseMissing('sessions', ['id' => $previousSessionId]);
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId, 'user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'another-users-session', 'user_id' => $otherUser->id]);
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_revokes_all_previous_sessions_tokens_and_remember_cookies(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->apiDeveloper()->create();
        $otherUser = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $user->createToken('Existing integration', ['assets:read']);
        $this->persistSession($user, 'first-device');
        $this->persistSession($user, 'second-device');
        $this->persistSession($otherUser, 'unaffected-device');
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'ResetPassword!2026',
            'password_confirmation' => 'ResetPassword!2026',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('ResetPassword!2026', $user->fresh()->password));
        $this->assertNotSame($oldRememberToken, $user->fresh()->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'unaffected-device', 'user_id' => $otherUser->id]);
        $this->assertGuest();
    }

    #[DataProvider('authenticatedPages')]
    public function test_a_session_with_an_old_password_hash_is_signed_out(string $path): void
    {
        $user = User::factory()->create();
        $oldPasswordHash = $user->password;
        $user->update(['password' => Hash::make('ChangedElsewhere!2026')]);

        $this->actingAs($user)->withSession(['password_hash_web' => $oldPasswordHash])
            ->get($path)->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public static function authenticatedPages(): array
    {
        return [
            'workspace page' => ['/dashboard'],
            'authentication page' => ['/confirm-password'],
        ];
    }

    #[DataProvider('inactiveActions')]
    public function test_inactive_sessions_cannot_perform_authenticated_password_actions(string $method, string $path, array $data): void
    {
        $user = User::factory()->inactive()->create();
        $oldPasswordHash = $user->password;

        $this->actingAs($user)->{$method}($path, $data)->assertRedirect(route('login'));

        $this->assertSame($oldPasswordHash, $user->fresh()->password);
        $this->assertGuest();
    }

    public static function inactiveActions(): array
    {
        return [
            'password update' => ['put', '/password', [
                'current_password' => 'password',
                'password' => 'NotAllowed!2026',
                'password_confirmation' => 'NotAllowed!2026',
            ]],
            'password confirmation' => ['post', '/confirm-password', ['password' => 'password']],
        ];
    }

    public function test_password_confirmation_rejects_array_input_with_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/confirm-password', ['password' => ['password']])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_password_update_rejects_an_array_current_password_with_422(): void
    {
        $user = User::factory()->create();
        $oldPasswordHash = $user->password;

        $this->actingAs($user)->putJson('/password', [
            'current_password' => ['password'],
            'password' => 'NotAllowed!2026',
            'password_confirmation' => 'NotAllowed!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->assertSame($oldPasswordHash, $user->fresh()->password);
    }

    public function test_password_reset_rejects_an_array_token_with_422(): void
    {
        $user = User::factory()->create();
        $oldPasswordHash = $user->password;
        $token = Password::createToken($user);

        $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => [$token],
            'password' => 'NotAllowed!2026',
            'password_confirmation' => 'NotAllowed!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');

        $this->assertSame($oldPasswordHash, $user->fresh()->password);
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
