<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\Role;
use App\Models\Asset;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_project_with_a_different_manager_from_the_client_contact(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();
        $manager = User::factory()->accountManager()->create();
        $designer = User::factory()->leadDesigner()->create();

        $this->actingAs($admin)->post('/projects', [
            'name' => 'Assigned campaign',
            'client_id' => $brand->client_id,
            'brand_id' => $brand->id,
            'account_manager_id' => $manager->id,
            'designer_ids' => [$designer->id],
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $project = Project::where('name', 'Assigned campaign')->firstOrFail();
        $this->assertSame($manager->id, $project->accountManager->id);
        $this->assertSame([$project->id], $manager->managedProjects()->pluck('id')->all());
        $this->assertSame([$designer->id], $project->designers()->pluck('users.id')->all());
        $this->assertNotSame($manager->id, $brand->client->fresh()->account_manager_id);
    }

    public function test_an_omitted_admin_assignment_defaults_to_the_client_contact(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();

        $this->actingAs($admin)->post('/projects', [
            'name' => 'Default assignment',
            'client_id' => $brand->client_id,
            'brand_id' => $brand->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'name' => 'Default assignment',
            'account_manager_id' => $brand->client->account_manager_id,
        ]);
    }

    public function test_administrator_can_reassign_a_project_and_only_the_new_manager_can_review_its_assets(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $newManager = User::factory()->accountManager()->create();
        $asset = Asset::factory()->pending()->create();
        $oldManager = $asset->project->accountManager;
        Storage::disk('local')->put($asset->latestVersion->file_path, 'pending-artwork');

        $this->actingAs($admin)->patch('/projects/'.$asset->project_id, $this->projectPayload($asset->project) + [
            'account_manager_id' => $newManager->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', ['id' => $asset->project_id, 'account_manager_id' => $newManager->id]);
        $this->actingAs($oldManager)->get('/assets/'.$asset->id)->assertForbidden();
        $this->post('/versions/'.$asset->latestVersion->id.'/approve')->assertForbidden();
        $this->actingAs($newManager)->get('/assets/'.$asset->id)->assertOk();
        $this->post('/versions/'.$asset->latestVersion->id.'/approve')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(AssetStatus::Approved, $asset->latestVersion->fresh()->status);
        $this->assertSame($newManager->id, $asset->fresh()->currentVersion->approved_by);
    }

    public function test_administrator_can_create_an_unassigned_project_even_when_the_client_has_a_contact(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();

        $this->actingAs($admin)->post('/projects', [
            'name' => 'Awaiting project manager',
            'client_id' => $brand->client_id,
            'brand_id' => $brand->id,
            'account_manager_id' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', ['name' => 'Awaiting project manager', 'account_manager_id' => null]);
        $this->assertSame(0, Project::visibleTo($brand->client->accountManager)->count());
    }

    public function test_updating_project_details_preserves_omitted_designer_assignments(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->draft()->create();
        $project = $asset->project;

        $this->actingAs($admin)->patch(route('projects.update', $project), [
            ...$this->projectPayload($project),
            'name' => 'Updated campaign name',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertSame('Updated campaign name', $project->fresh()->name);
        $this->assertSame([$asset->user_id], $project->designers()->pluck('users.id')->all());
    }

    public function test_an_empty_designer_selection_explicitly_clears_project_assignments(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->draft()->create();
        $project = $asset->project;

        $this->actingAs($admin)->patch(route('projects.update', $project), [
            ...$this->projectPayload($project),
            'designer_ids' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertSame([], $project->designers()->pluck('users.id')->all());
        $this->assertModelExists($asset);
    }

    public function test_an_explicit_empty_assignment_removes_project_access_without_falling_back_to_the_client_contact(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->approved()->create();
        $manager = $asset->project->accountManager;

        $this->actingAs($admin)->patch('/projects/'.$asset->project_id, $this->projectPayload($asset->project) + [
            'account_manager_id' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', ['id' => $asset->project_id, 'account_manager_id' => null]);
        $this->assertSame($manager->id, $asset->client->fresh()->account_manager_id);
        $this->assertSame(0, Asset::visibleTo($manager)->count());
        $this->actingAs($manager)->get('/projects')->assertOk()->assertViewHas('projects', fn ($projects) => $projects->isEmpty());
    }

    public function test_managers_see_only_their_projects_assets_reviews_and_counts_inside_a_shared_client(): void
    {
        $firstManager = User::factory()->accountManager()->create();
        $secondManager = User::factory()->accountManager()->create();
        $client = Client::factory()->for($firstManager, 'accountManager')->create();
        $brand = Brand::factory()->for($client)->create();
        $firstProject = Project::factory()->for($client)->for($brand)->for($firstManager, 'accountManager')->create(['name' => 'First manager campaign']);
        $secondProject = Project::factory()->for($client)->for($brand)->for($secondManager, 'accountManager')->create(['name' => 'Second manager campaign']);
        $unassignedProject = Project::factory()->for($client)->for($brand)->create(['account_manager_id' => null]);
        $firstAsset = Asset::factory()->for($firstProject)->pending()->create(['title' => 'First manager artwork']);
        $secondAsset = Asset::factory()->for($secondProject)->pending()->create(['title' => 'Second manager artwork']);
        Asset::factory()->for($unassignedProject)->pending()->create(['title' => 'Unassigned artwork']);

        $this->actingAs($firstManager)->get('/projects')->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$firstProject->id]);
        $this->get('/assets')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$firstAsset->id]);
        $this->get('/approvals')->assertOk()
            ->assertViewHas('versions', fn ($versions) => $versions->pluck('asset_id')->all() === [$firstAsset->id]);
        $this->get('/clients')->assertOk()
            ->assertViewHas('clients', fn ($clients) => $clients->first()->projects_count === 1 && $clients->first()->assets_count === 1);
        $this->get('/brands')->assertOk()
            ->assertViewHas('brands', fn ($brands) => $brands->first()->projects_count === 1);
        $this->get('/reports')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1 && $stats['pending'] === 1)
            ->assertViewHas('byProject', fn ($projects) => $projects->pluck('label')->all() === [$firstProject->name]);
        $this->get('/assets/'.$secondAsset->id)->assertForbidden();
        $this->post('/versions/'.$secondAsset->latestVersion->id.'/approve')->assertForbidden();

        $this->actingAs($secondManager)->get('/projects')->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$secondProject->id]);
        $this->get('/assets')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$secondAsset->id]);
        $this->assertSame(AssetStatus::Pending, $secondAsset->latestVersion->fresh()->status);
    }

    public function test_project_assignment_exposes_parent_metadata_without_granting_control_of_the_client_or_brand(): void
    {
        $manager = User::factory()->accountManager()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();

        $this->assertTrue(Gate::forUser($manager)->allows('view', $project->client));
        $this->assertTrue(Gate::forUser($manager)->allows('view', $project->brand));
        $this->assertFalse(Gate::forUser($manager)->allows('update', $project->client));
        $this->assertFalse(Gate::forUser($manager)->allows('update', $project->brand));
        $this->assertFalse(Gate::forUser($manager)->allows('update', $project));
        $this->actingAs($manager)->get('/projects')->assertOk()->assertViewHas('clients', fn ($clients) => $clients->isEmpty());
        $this->get('/brands')->assertOk()->assertViewHas('clients', fn ($clients) => $clients->isEmpty());
        $this->post('/projects', $this->projectPayload($project))->assertForbidden();
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_managers_cannot_create_projects_even_for_their_primary_client(): void
    {
        $brand = Brand::factory()->create();
        $manager = $brand->client->accountManager;

        $this->actingAs($manager)->post('/projects', [
            'name' => 'Manager-created campaign',
            'client_id' => $brand->client_id,
            'brand_id' => $brand->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('projects', ['name' => 'Manager-created campaign']);
    }

    public function test_a_manager_cannot_reassign_a_project_or_take_over_another_managers_project(): void
    {
        $project = Project::factory()->create();
        $manager = $project->accountManager;
        $otherManager = User::factory()->accountManager()->create();

        $this->actingAs($manager)->patch('/projects/'.$project->id, $this->projectPayload($project) + [
            'account_manager_id' => $otherManager->id,
        ])->assertForbidden();
        $this->assertSame($manager->id, $project->fresh()->account_manager_id);
        $this->actingAs($otherManager)->patch('/projects/'.$project->id, $this->projectPayload($project))->assertForbidden();
        $this->assertSame($manager->id, $project->fresh()->account_manager_id);
    }

    public function test_an_empty_assignment_in_a_manager_update_cannot_remove_the_manager(): void
    {
        $project = Project::factory()->create();
        $manager = $project->accountManager;

        $this->actingAs($manager)->patch('/projects/'.$project->id, $this->projectPayload($project) + [
            'account_manager_id' => '',
        ])->assertForbidden();

        $this->assertSame($manager->id, $project->fresh()->account_manager_id);
    }

    #[DataProvider('ineligibleManagers')]
    public function test_project_assignment_rejects_users_who_are_not_active_account_managers(Role $role, bool $active): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $ineligible = User::factory()->create(['role' => $role, 'is_active' => $active]);

        $this->actingAs($admin)->patch('/projects/'.$project->id, $this->projectPayload($project) + [
            'account_manager_id' => $ineligible->id,
        ])->assertSessionHasErrors('account_manager_id');

        $this->assertSame($project->account_manager_id, $project->fresh()->account_manager_id);
    }

    public static function ineligibleManagers(): array
    {
        return [
            'inactive account manager' => [Role::AccountManager, false],
            'designer' => [Role::LeadDesigner, true],
            'administrator' => [Role::Admin, true],
        ];
    }

    #[DataProvider('removedManagerAccess')]
    public function test_deactivating_or_changing_the_role_of_a_manager_clears_project_assignments(Role $nextRole, bool $active): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $manager = $project->accountManager;

        $this->actingAs($admin)->patch('/users/'.$manager->id, [
            'name' => $manager->name,
            'email' => $manager->email,
            'role' => $nextRole->value,
            'is_active' => $active,
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $this->assertNull($project->fresh()->account_manager_id);
        $this->assertNull($project->client->fresh()->account_manager_id);
        $this->assertSame(0, $manager->fresh()->managedProjects()->count());
    }

    public static function removedManagerAccess(): array
    {
        return [
            'deactivated' => [Role::AccountManager, false],
            'changed to designer' => [Role::LeadDesigner, true],
        ];
    }

    public function test_a_manager_assigned_only_to_a_project_cannot_delete_their_account(): void
    {
        $manager = User::factory()->accountManager()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();

        $this->actingAs($manager)->get('/profile')->assertOk()->assertViewHas('canDeleteAccount', false);
        $this->delete('/profile', ['password' => 'password'])->assertForbidden();

        $this->assertModelExists($manager);
        $this->assertSame($manager->id, $project->fresh()->account_manager_id);
    }

    public function test_changing_a_client_contact_does_not_reassign_existing_projects(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->approved()->create();
        $originalManager = $asset->project->accountManager;
        $newContact = User::factory()->accountManager()->create();

        $this->actingAs($admin)->patch('/clients/'.$asset->client_id, [
            'name' => $asset->client->name,
            'account_manager_id' => $newContact->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('clients.index'));

        $this->assertSame($newContact->id, $asset->client->fresh()->account_manager_id);
        $this->assertSame($originalManager->id, $asset->project->fresh()->account_manager_id);
        $this->assertTrue(Gate::forUser($originalManager)->allows('view', $asset));
        $this->assertFalse(Gate::forUser($newContact)->allows('view', $asset));
    }

    private function projectPayload(Project $project): array
    {
        return [
            'name' => $project->name,
            'client_id' => $project->client_id,
            'brand_id' => $project->brand_id,
        ];
    }
}
