<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleWorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('webAssetPermissions')]
    public function test_web_asset_access_matches_the_workspaces_role(Role $role, bool $allowed): void
    {
        $user = User::factory()->make(['role' => $role]);

        $this->assertSame($allowed, Gate::forUser($user)->allows('view-web-assets'));
    }

    public static function webAssetPermissions(): array
    {
        return [
            'administrator' => [Role::Admin, true],
            'account manager' => [Role::AccountManager, true],
            'lead designer' => [Role::LeadDesigner, true],
            'client representative' => [Role::ClientRep, true],
            'API developer' => [Role::ApiDeveloper, false],
            'awaiting access' => [Role::Pending, false],
        ];
    }

    public function test_api_developers_cannot_open_web_asset_pages_even_for_their_assigned_brand(): void
    {
        $asset = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $this->actingAs($developer);

        $this->get('/assets')->assertForbidden();
        $this->get('/assets/'.$asset->id)->assertForbidden();
        $this->get('/assets/'.$asset->id.'/download')->assertForbidden();
        $this->get('/versions/'.$asset->current_version_id.'/preview')->assertForbidden();
    }

    public function test_client_library_ignores_removed_status_and_brand_filters_without_widening_access(): void
    {
        $approved = Asset::factory()->approved()->create();
        Asset::factory()->for($approved->project)->pending()->create();
        $unassigned = Asset::factory()->approved()->create();
        $client = User::factory()->clientRep()->create();
        $client->brands()->attach($approved->project->brand);

        $this->actingAs($client)->get('/assets?status=draft&brand_id='.$unassigned->project->brand_id)
            ->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$approved->id]);
    }

    public function test_integration_dashboard_counts_only_the_developers_tokens_and_permitted_brands(): void
    {
        $this->freezeTime();
        $developer = User::factory()->apiDeveloper()->create();
        $brand = Brand::factory()->create();
        $developer->brands()->attach($brand);
        $developer->createToken('No expiry', ['assets:read']);
        $developer->createToken('Current integration', ['assets:read'], now()->addDay());
        $developer->createToken('Expired integration', ['assets:read'], now()->subDay());
        User::factory()->apiDeveloper()->create()->createToken('Another account', ['assets:read']);
        Brand::factory()->create();

        $this->actingAs($developer)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('tokenStats', ['active' => 2, 'expired' => 1])
            ->assertViewHas('permittedBrands', fn ($brands) => $brands->modelKeys() === [$brand->id]);
    }
}
