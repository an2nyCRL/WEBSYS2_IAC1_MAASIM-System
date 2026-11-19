<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_client_representative_with_explicit_brand_access(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();

        $this->actingAs($admin)->post('/users', [
            'name' => 'Client Contact',
            'email' => 'contact@example.test',
            'password' => 'NewAccount!123',
            'role' => 'client_rep',
            'is_active' => true,
            'brand_ids' => [$brand->id],
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $created = User::where('email', 'contact@example.test')->firstOrFail();
        $this->assertSame(Role::ClientRep, $created->role);
        $this->assertSame([$brand->id], $created->brands()->pluck('brands.id')->all());
        $this->assertTrue(Hash::check('NewAccount!123', $created->password));
    }

    public function test_client_representatives_cannot_create_administrator_accounts(): void
    {
        $representative = User::factory()->clientRep()->create();

        $this->actingAs($representative)->post('/users', [
            'name' => 'Forged Administrator',
            'email' => 'forged@example.test',
            'password' => 'NewAccount!123',
            'role' => 'admin',
            'is_active' => true,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'forged@example.test']);
    }

    public function test_an_access_change_replaces_brand_assignments_and_revokes_existing_tokens(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $oldBrand = Brand::factory()->create();
        $newBrand = Brand::factory()->create();
        $developer->brands()->attach($oldBrand);
        $developer->createToken('Old integration', ['assets:read']);

        $this->actingAs($admin)->patch('/users/'.$developer->id, [
            'name' => $developer->name,
            'email' => $developer->email,
            'role' => 'api_developer',
            'is_active' => true,
            'brand_ids' => [$newBrand->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([$newBrand->id], $developer->brands()->pluck('brands.id')->all());
        $this->assertSame(0, $developer->tokens()->count());
    }

    public function test_administrators_cannot_lock_themselves_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => false,
        ])->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }

    public function test_changing_an_email_clears_verification_and_remembered_access(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->clientRep()->create(['remember_token' => 'previous-remember-token']);

        $this->actingAs($admin)->patch('/users/'.$user->id, [
            'name' => $user->name,
            'email' => 'changed-address@example.test',
            'role' => 'client_rep',
            'is_active' => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $this->assertSame('changed-address@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNotSame('previous-remember-token', $user->fresh()->getRememberToken());
    }

    public function test_an_admin_can_change_their_own_password_and_keep_the_current_login(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/users')->assertOk();
        $oldSessionId = session()->getId();

        $this->patch('/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => true,
            'password' => 'ChangedAdminPassword!123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('ChangedAdminPassword!123', $admin->fresh()->password));
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->get('/users')->assertOk();
        $this->assertAuthenticatedAs($admin);
    }
}
