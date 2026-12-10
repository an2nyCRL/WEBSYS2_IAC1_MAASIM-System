<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_an_assigned_manager_must_be_deactivated_instead_of_deleted(): void
    {
        $manager = User::factory()->accountManager()->create();
        $client = Client::factory()->create(['account_manager_id' => $manager->id]);

        $this->actingAs($manager)->get('/profile')->assertOk()->assertViewHas('canDeleteAccount', false);
        $this->delete('/profile', ['password' => 'password'])->assertForbidden();

        $this->assertModelExists($manager);
        $this->assertSame($manager->id, $client->fresh()->account_manager_id);
    }

    public function test_an_unassigned_reviewer_with_approval_history_cannot_delete_their_account(): void
    {
        $manager = User::factory()->accountManager()->create();
        $asset = Asset::factory()->approved($manager)->create();

        $this->actingAs($manager)->delete('/profile', ['password' => 'password'])->assertForbidden();

        $this->assertModelExists($manager);
        $this->assertSame($manager->id, $asset->currentVersion->fresh()->approved_by);
    }
}
