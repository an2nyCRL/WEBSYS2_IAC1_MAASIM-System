<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationLifecycleTest extends TestCase
{
    use DatabaseMigrations;

    public function test_governance_migration_rolls_back_and_reapplies_without_losing_starter_assets(): void
    {
        $asset = Asset::factory()->approved()->create(['title' => 'Preserved client artwork']);
        $userCount = DB::table('users')->count();

        $this->artisan('migrate:rollback', ['--step' => 3, '--force' => true])->assertExitCode(0);

        $this->assertFalse(Schema::hasTable('asset_versions'));
        $this->assertFalse(Schema::hasColumn('assets', 'archived_at'));
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'client_id' => $asset->client_id,
            'project_id' => $asset->project_id,
            'title' => 'Preserved client artwork',
            'status' => 'approved',
        ]);
        $this->assertSame($userCount, DB::table('users')->count());

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $restored = $asset->fresh();
        $this->assertSame($asset->id, $restored->currentVersion->asset_id);
        $this->assertSame($asset->file_path, $restored->currentVersion->file_path);
        $this->assertSame($asset->client_id, $restored->project->brand->client_id);
        $this->assertDatabaseCount('asset_versions', 1);
    }

    public function test_all_migrations_roll_back_cleanly_with_existing_records(): void
    {
        Asset::factory()->approved()->create();

        $this->artisan('migrate:reset', ['--force' => true])->assertExitCode(0);

        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('assets'));
        $this->assertFalse(Schema::hasTable('clients'));
        $this->assertDatabaseCount('migrations', 0);
    }

    public function test_project_manager_migration_preserves_records_and_backfills_only_active_client_managers(): void
    {
        $project = Project::factory()->create(['name' => 'Preserved project']);
        $inactiveProject = Project::factory()->create();
        $inactiveProject->client->accountManager->update(['is_active' => false]);
        $invalidRoleProject = Project::factory()->create();
        $designer = User::factory()->leadDesigner()->create();
        $invalidRoleProject->client->update(['account_manager_id' => $designer->id]);

        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->assertExitCode(0);

        $this->assertFalse(Schema::hasColumn('projects', 'account_manager_id'));
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Preserved project']);
        $this->assertDatabaseCount('projects', 3);

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $this->assertSame($project->client->account_manager_id, $project->fresh()->account_manager_id);
        $this->assertNull($inactiveProject->fresh()->account_manager_id);
        $this->assertNull($invalidRoleProject->fresh()->account_manager_id);
        $this->assertDatabaseCount('projects', 3);
    }
}
