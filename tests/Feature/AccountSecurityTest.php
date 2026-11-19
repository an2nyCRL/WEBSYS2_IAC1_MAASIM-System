<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_ignores_privileged_role_and_client_assignments(): void
    {
        $brand = Brand::factory()->create();

        $response = $this->post('/register', [
            'name' => 'New Registration',
            'email' => 'new-registration@example.test',
            'password' => 'SecurePassword!123',
            'password_confirmation' => 'SecurePassword!123',
            'role' => 'admin',
            'client_id' => $brand->client_id,
            'brand_ids' => [$brand->id],
            'is_active' => true,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $user = User::where('email', 'new-registration@example.test')->firstOrFail();
        $this->assertSame(Role::Pending, $user->role);
        $this->assertNull($user->client_id);
        $this->assertSame(0, $user->brands()->count());
    }

    public function test_disabled_accounts_cannot_log_in_with_a_valid_password(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unassigned_registrations_cannot_open_the_asset_library(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)->get('/assets')->assertForbidden();
    }

    public function test_client_representatives_cannot_open_user_administration(): void
    {
        $user = User::factory()->clientRep()->create();

        $this->actingAs($user)->get('/users')->assertForbidden();
    }

    public function test_deactivating_an_existing_session_blocks_its_next_request(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/assets')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
