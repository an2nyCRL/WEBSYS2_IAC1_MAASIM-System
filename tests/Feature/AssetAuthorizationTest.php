<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssetAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('rolePermissions')]
    public function test_asset_policy_applies_the_role_matrix(Role $role, bool $view, bool $create, bool $update, bool $download): void
    {
        $user = User::factory()->create(['role' => $role]);
        $asset = $role === Role::LeadDesigner
            ? Asset::factory()->for($user, 'designer')->approved()->create()
            : Asset::factory()->approved()->create();
        $user->brands()->attach($asset->project->brand);
        $asset->project->designers()->syncWithoutDetaching([$user->id]);

        if ($role === Role::AccountManager) {
            $asset->project->update(['account_manager_id' => $user->id]);
        }

        $this->assertSame($view, Gate::forUser($user)->allows('view', $asset));
        $this->assertSame($create, Gate::forUser($user)->allows('create', Asset::class));
        $this->assertSame($update, Gate::forUser($user)->allows('update', $asset));
        $this->assertSame($download, Gate::forUser($user)->allows('download', $asset));
    }

    public static function rolePermissions(): array
    {
        return [
            'administrator' => [Role::Admin, true, false, false, true],
            'account manager' => [Role::AccountManager, true, false, false, true],
            'owning designer' => [Role::LeadDesigner, true, true, true, true],
            'client representative' => [Role::ClientRep, true, false, false, true],
            'API developer' => [Role::ApiDeveloper, true, false, false, true],
            'unassigned registration' => [Role::Pending, false, false, false, false],
        ];
    }

    public function test_a_manager_cannot_approve_a_file_they_uploaded_before_their_role_changed(): void
    {
        $manager = User::factory()->accountManager()->create();
        $asset = Asset::factory()->pending()->create();
        $asset->project->update(['account_manager_id' => $manager->id]);
        $asset->latestVersion->update(['uploaded_by' => $manager->id]);

        $this->assertFalse(Gate::forUser($manager)->allows('review', $asset->fresh()));
    }

    public function test_a_designer_cannot_modify_another_designers_asset_in_a_shared_project(): void
    {
        $otherDesigner = User::factory()->leadDesigner()->create();
        $asset = Asset::factory()->approved()->create();
        $asset->project->designers()->attach($otherDesigner);

        $this->assertTrue(Gate::forUser($otherDesigner)->allows('view', $asset));
        $this->assertFalse(Gate::forUser($otherDesigner)->allows('update', $asset));
    }

    public function test_account_managers_cannot_review_another_managers_client_account(): void
    {
        $otherManager = User::factory()->accountManager()->create();
        $asset = Asset::factory()->pending()->create();

        $this->assertFalse(Gate::forUser($otherManager)->allows('view', $asset));
        $this->assertFalse(Gate::forUser($otherManager)->allows('review', $asset));
    }

    public function test_inactive_users_have_no_asset_permissions_even_if_they_are_administrators(): void
    {
        $admin = User::factory()->admin()->inactive()->create();
        $asset = Asset::factory()->approved()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('view', $asset));
        $this->assertFalse(Gate::forUser($admin)->allows('download', $asset));
    }
}
