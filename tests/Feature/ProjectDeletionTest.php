<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectDeletionTest extends TestCase
{
    use DatabaseMigrations;

    public function test_administrator_can_delete_a_project_and_its_asset_media(): void
    {
        config(['filesystems.media_disk' => 'local']);
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $asset = Asset::factory()->for($project)->create();
        $initialVersion = $asset->versions()->firstOrFail();
        $olderVersion = AssetVersion::factory()->for($asset)->create([
            'version' => 2,
            'file_path' => 'assets/project-deletion/older-version.png',
        ]);
        $mediaPaths = [$initialVersion->file_path, $olderVersion->file_path];

        foreach ($mediaPaths as $mediaPath) {
            Storage::disk('local')->put($mediaPath, 'project media');
        }

        $this->actingAs($admin)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Delete project');

        $this->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('asset_versions', ['asset_id' => $asset->id]);

        foreach ($mediaPaths as $mediaPath) {
            $this->assertFalse(Storage::disk('local')->exists($mediaPath));
        }
    }

    public function test_project_deletion_keeps_media_referenced_by_another_project(): void
    {
        config(['filesystems.media_disk' => 'local']);
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $sharedPath = 'assets/project-deletion/shared.png';
        Asset::factory()->for($project)->create(['file_path' => $sharedPath]);
        $otherAsset = Asset::factory()->create(['file_path' => $sharedPath]);
        Storage::disk('local')->put($sharedPath, 'shared media');

        $this->actingAs($admin)->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('assets', ['id' => $otherAsset->id]);
        $this->assertTrue(Storage::disk('local')->exists($sharedPath));
    }

    public function test_assigned_account_manager_can_delete_their_project(): void
    {
        $manager = User::factory()->accountManager()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();

        $this->actingAs($manager)->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_account_manager_cannot_delete_another_managers_project(): void
    {
        $manager = User::factory()->accountManager()->create();
        $projectOwner = User::factory()->accountManager()->create();
        $project = Project::factory()->for($projectOwner, 'accountManager')->create();

        $this->actingAs($manager)->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_assigned_designer_cannot_delete_a_project(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->create();
        $project->designers()->attach($designer);

        $this->actingAs($designer)->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }
}
