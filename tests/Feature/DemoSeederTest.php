<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetVersion;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_has_consistent_relationships_real_private_files_and_working_accounts(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Client::count());
        $this->assertSame(20, Brand::count());
        $this->assertSame(50, User::count());
        $this->assertSame(100, Project::count());
        $this->assertSame(1000, Asset::count());
        $this->assertSame(600, Asset::where('file_type', 'image')->count());
        $this->assertSame(200, Asset::where('file_type', 'pdf')->count());
        $this->assertSame(200, Asset::where('file_type', 'video')->count());
        $this->assertSame(40, Tag::count());
        $this->assertGreaterThanOrEqual(2000, AssetActivity::count());
        $this->assertSame(3000, DB::table('asset_tag')->count());
        $this->assertGreaterThan(0, Asset::where('status', 'pending')->count());
        $this->assertGreaterThan(0, Asset::where('status', 'draft')->count());
        $this->assertGreaterThan(0, Asset::where('status', 'rejected')->count());
        $this->assertGreaterThan(0, Asset::whereNotNull('current_version_id')->count());
        $this->assertGreaterThanOrEqual(1000, User::count() + Client::count() + Brand::count() + Project::count() + Asset::count() + AssetVersion::count() + AssetActivity::count() + Tag::count());
        $this->assertGreaterThanOrEqual(1000, AssetVersion::count());
        $this->assertGreaterThan(0, Client::query()->first()->designerAssets()->count());
        $this->assertFalse(Asset::whereHas('project', fn (Builder $query) => $query->whereColumn('projects.client_id', '!=', 'assets.client_id'))->exists());

        foreach (AssetVersion::query()->distinct()->pluck('file_path') as $path) {
            Storage::disk('local')->assertExists($path);
        }

        foreach (['admin', 'manager', 'designer', 'client', 'developer', 'pending'] as $account) {
            $user = User::where('email', $account.'@maasim.test')->firstOrFail();
            $this->assertTrue(Hash::check('MaasimDemo!2026', $user->password));
        }

        $manager = User::where('email', 'manager@maasim.test')->firstOrFail();
        $this->assertSame(30, $manager->managedProjects()->count());
        $this->assertSame(300, Asset::visibleTo($manager)->count());
        $this->assertSame(0, Project::whereNull('account_manager_id')->count());
        $this->actingAs($manager)->get('/projects')->assertOk()->assertViewHas('projects', fn ($projects) => $projects->total() === 30);
        $this->get('/assets')->assertOk()->assertViewHas('assets', fn ($assets) => $assets->total() === 300);

        $representative = User::where('email', 'client@maasim.test')->firstOrFail();
        $this->assertSame(1, $representative->brands()->count());
        $this->assertGreaterThan(0, Asset::visibleTo($representative)->count());
        $approvedPdf = Asset::visibleTo($representative)
            ->whereHas('currentVersion', fn (Builder $query) => $query->where('file_type', 'pdf'))
            ->first();
        $this->assertNotNull($approvedPdf);
        $this->actingAs($representative)->get(route('assets.download', $approvedPdf))->assertDownload();
        $this->assertGreaterThan(0, Asset::whereHas('latestVersion', fn (Builder $query) => $query->where('status', 'pending'))->whereNotNull('current_version_id')->count());
    }

    public function test_seeder_does_not_overwrite_an_existing_database(): void
    {
        $owner = User::factory()->admin()->create(['name' => 'Existing Owner']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame('Existing Owner', $owner->fresh()->name);
        $this->assertSame(0, Asset::count());
    }
}
