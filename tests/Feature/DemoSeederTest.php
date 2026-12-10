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
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use DatabaseMigrations;

    public function test_demo_has_consistent_relationships_real_private_files_and_working_accounts(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        config(['demo.password' => 'PrivateDemo-Only!9347']);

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
            $this->assertTrue(Hash::check('PrivateDemo-Only!9347', $user->password));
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
        $passwordHash = $owner->password;
        config(['demo.password' => 'invalid']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame('Existing Owner', $owner->fresh()->name);
        $this->assertSame($passwordHash, $owner->fresh()->password);
        $this->assertSame(0, Asset::count());
    }

    public function test_random_demo_password_is_printed_once_only_after_the_database_commits(): void
    {
        Storage::fake('local');
        config(['demo.password' => null]);
        DB::beginTransaction();

        Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->assertStringNotContainsString('Demo account password:', Artisan::output());
        DB::commit();
        $output = Artisan::output();
        $this->assertSame(1, substr_count($output, 'Demo account password:'));
        $this->assertSame(1, preg_match('/Demo account password: ([^\r\n]+)/', $output, $matches));
        $this->assertGreaterThanOrEqual(32, strlen($matches[1]));
        $this->assertNotSame('MaasimDemo!2026', $matches[1]);
        $admin = User::where('email', 'admin@maasim.test')->firstOrFail();
        $this->assertTrue(Hash::check($matches[1], $admin->password));
        $this->assertFalse(Hash::check('MaasimDemo!2026', $admin->password));
        $this->assertStringContainsString('Secure or deactivate sample accounts before public access.', $output);
    }

    #[TestWith(['short'])]
    #[TestWith(['MaasimDemo!2026'])]
    #[TestWith(["StrongBut\0Invalid123!"])]
    public function test_invalid_configured_demo_passwords_fail_before_creating_records_or_files(string $password): void
    {
        Storage::fake('local');
        config(['demo.password' => $password]);

        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('An invalid demonstration password was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('DEMO_PASSWORD', $exception->errors());
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('assets', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
