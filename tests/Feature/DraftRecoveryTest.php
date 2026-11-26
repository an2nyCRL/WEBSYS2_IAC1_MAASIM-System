<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DraftRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expired_draft_can_receive_corrected_rights_and_a_replacement_file_without_changing_publication(): void
    {
        Storage::fake('local');
        $this->freezeTime();
        $asset = Asset::factory()->approved()->create();
        $published = $asset->currentVersion;
        $draft = AssetVersion::factory()->for($asset)->expired()->create(['version' => 2]);
        Storage::disk('local')->put($published->file_path, 'published-file');
        Storage::disk('local')->put($draft->file_path, 'old-draft-file');

        $this->actingAs($asset->designer)->patch('/assets/'.$asset->id, [
            'title' => $asset->title,
            'draft_version_id' => $draft->id,
            'usage_rights' => 'Renewed permission for this brand campaign.',
            'expires_at' => now()->addMonth()->toDateString(),
            'file' => UploadedFile::fake()->image('corrected-draft.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $updatedDraft = $draft->fresh();
        $this->assertSame(AssetStatus::Draft, $updatedDraft->status);
        $this->assertFalse($updatedDraft->isExpired());
        $this->assertSame('Renewed permission for this brand campaign.', $updatedDraft->usage_rights);
        $this->assertSame($published->id, $asset->fresh()->current_version_id);
        $this->assertSame(2, $asset->versions()->count());
        $this->assertSame('published-file', Storage::disk('local')->get($published->file_path));
        Storage::disk('local')->assertExists($updatedDraft->file_path);
        Storage::disk('local')->assertMissing($draft->file_path);
    }

    public function test_replacing_a_draft_does_not_delete_a_sample_file_shared_by_another_asset(): void
    {
        Storage::fake('local');
        $sharedPath = 'assets/demo/shared-artwork.png';
        $draftAsset = Asset::factory()->draft()->create(['file_path' => $sharedPath]);
        $publishedAsset = Asset::factory()->approved()->create(['file_path' => $sharedPath]);
        Storage::disk('local')->put($sharedPath, 'shared-sample-content');

        $this->actingAs($draftAsset->designer)->patch('/assets/'.$draftAsset->id, [
            'title' => $draftAsset->title,
            'draft_version_id' => $draftAsset->latestVersion->id,
            'usage_rights' => 'Corrected campaign permissions.',
            'file' => UploadedFile::fake()->image('corrected.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        Storage::disk('local')->assertExists($sharedPath);
        $this->assertSame('shared-sample-content', Storage::disk('local')->get($publishedAsset->fresh()->currentVersion->file_path));
        $this->assertNotSame($sharedPath, $draftAsset->fresh()->latestVersion->file_path);
    }

    #[DataProvider('protectedStatuses')]
    public function test_pending_and_approved_versions_cannot_have_their_rights_mutated(AssetStatus $status): void
    {
        $asset = $status === AssetStatus::Approved
            ? Asset::factory()->approved()->create()
            : Asset::factory()->pending()->create();
        $version = $asset->latestVersion;
        $previousRights = $version->usage_rights;

        $this->actingAs($asset->designer)->patchJson('/assets/'.$asset->id, [
            'title' => $asset->title,
            'draft_version_id' => $version->id,
            'usage_rights' => 'Unauthorized replacement rights.',
            'expires_at' => null,
        ])->assertUnprocessable();

        $this->assertSame($previousRights, $version->fresh()->usage_rights);
        $this->assertSame($status, $version->fresh()->status);
    }

    public static function protectedStatuses(): array
    {
        return [
            'pending review' => [AssetStatus::Pending],
            'approved publication' => [AssetStatus::Approved],
        ];
    }

    public function test_editing_an_older_draft_returns_422_and_preserves_both_versions(): void
    {
        $asset = Asset::factory()->draft()->create();
        $older = $asset->latestVersion;
        $latest = AssetVersion::factory()->for($asset)->create(['version' => 2]);

        $this->actingAs($asset->designer)->patchJson('/assets/'.$asset->id, [
            'title' => $asset->title,
            'draft_version_id' => $older->id,
            'usage_rights' => 'Stale form change.',
        ])->assertUnprocessable();

        $this->assertNotSame('Stale form change.', $older->fresh()->usage_rights);
        $this->assertNotSame('Stale form change.', $latest->fresh()->usage_rights);
    }

    public function test_a_draft_identifier_from_another_asset_cannot_be_submitted(): void
    {
        $asset = Asset::factory()->draft()->create();
        $otherAsset = Asset::factory()->draft()->create();
        $otherVersion = $otherAsset->latestVersion;

        $this->actingAs($asset->designer)->patchJson('/assets/'.$asset->id, [
            'title' => $asset->title,
            'draft_version_id' => $otherVersion->id,
            'usage_rights' => 'Wrong asset change.',
        ])->assertNotFound();

        $this->assertNotSame('Wrong asset change.', $otherVersion->fresh()->usage_rights);
    }

    public function test_rights_fields_without_a_draft_identifier_are_rejected(): void
    {
        $asset = Asset::factory()->approved()->create();
        $version = $asset->currentVersion;

        $this->actingAs($asset->designer)->patchJson('/assets/'.$asset->id, [
            'title' => 'Changed title',
            'usage_rights' => 'Bypass attempt.',
            'expires_at' => null,
        ])->assertUnprocessable();

        $this->assertNotSame('Changed title', $asset->fresh()->title);
        $this->assertNotSame('Bypass attempt.', $version->fresh()->usage_rights);
    }
}
