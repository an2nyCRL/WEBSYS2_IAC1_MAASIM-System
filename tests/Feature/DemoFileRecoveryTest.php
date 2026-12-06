<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoFileRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_demo_photo_is_restored_the_first_time_it_is_requested(): void
    {
        Storage::fake('local');
        $manifest = json_decode(file_get_contents(database_path('seed-assets/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $sample = collect($manifest)->firstWhere('file_type', 'image');
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->create(['file_path' => 'assets/demo/'.$sample['filename'], 'mime_type' => $sample['mime_type']]);

        Storage::disk('local')->assertMissing('assets/demo/'.$sample['filename']);

        $this->actingAs($admin)->get(route('versions.preview', $asset->latestVersion))->assertOk();

        Storage::disk('local')->assertExists('assets/demo/'.$sample['filename']);
    }

    public function test_files_outside_the_demo_folder_are_never_invented(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->create(['file_path' => 'assets/factory/missing.png']);

        $this->actingAs($admin)->get(route('versions.preview', $asset->latestVersion))->assertNotFound();
    }
}
