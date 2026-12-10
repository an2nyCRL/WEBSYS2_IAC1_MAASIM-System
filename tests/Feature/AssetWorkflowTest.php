<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\User;
use App\Services\AssetWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AssetWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_pending_revision_keeps_the_previous_approved_file_published(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $oldCurrent = $asset->current_version_id;

        $this->actingAs($asset->designer)->post('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('revision.png'),
            'usage_rights' => 'Web and print.',
            'submit_for_review' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $asset->refresh();
        $this->assertSame($oldCurrent, $asset->current_version_id);
        $this->assertSame(2, $asset->versions()->count());
        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->status);
        $this->assertTrue($asset->isAvailable());
        Storage::disk('local')->assertExists($asset->latestVersion->file_path);
    }

    public function test_deactivating_a_designer_during_storage_cancels_the_revision_and_preserves_the_published_file(): void
    {
        $disk = Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $current = $asset->currentVersion;
        $disk->put($current->file_path, 'published-content');
        $storage = Mockery::mock($disk);
        $storage->shouldReceive('putFileAs')->once()->andReturnUsing(function (...$arguments) use ($disk, $asset): string {
            $path = $disk->putFileAs(...$arguments);
            User::query()->whereKey($asset->user_id)->update(['is_active' => false]);

            return $path;
        });
        Storage::set('local', $storage);

        $this->actingAs($asset->designer)->post('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('cancelled-revision.png'),
            'usage_rights' => 'Campaign permission.',
        ])->assertForbidden();

        $this->assertDatabaseCount('asset_versions', 1);
        $this->assertDatabaseCount('asset_activities', 0);
        $this->assertSame($current->id, $asset->fresh()->current_version_id);
        $this->assertSame([$current->file_path], $disk->allFiles());
        $this->assertSame('published-content', $disk->get($current->file_path));
    }

    public function test_account_manager_approval_publishes_only_the_latest_revision(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $oldCurrent = $asset->currentVersion;
        $revision = AssetVersion::factory()->for($asset)->pending()->create(['version' => 2]);
        Storage::disk('local')->put($revision->file_path, 'new-approved-file');

        $this->actingAs($asset->client->accountManager)->post('/versions/'.$revision->id.'/approve')
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame($revision->id, $asset->fresh()->current_version_id);
        $this->assertSame(AssetStatus::Approved, $revision->fresh()->status);
        $this->assertSame(AssetStatus::Approved, $oldCurrent->fresh()->status);
        $this->assertDatabaseHas('asset_activities', ['asset_version_id' => $revision->id, 'action' => 'approved']);
        Storage::disk('local')->assertExists($revision->file_path);
    }

    public function test_rolling_back_a_revision_removes_its_file_and_preserves_the_published_version(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $current = $asset->currentVersion;
        Storage::disk('local')->put($current->file_path, 'published-file');
        $revision = null;

        try {
            DB::transaction(function () use ($asset, &$revision): void {
                $revision = app(AssetWorkflow::class)->uploadVersion($asset->designer, $asset, [
                    'usage_rights' => 'Replacement campaign permission.',
                ], UploadedFile::fake()->image('cancelled-revision.png'));

                throw new RuntimeException('Cancel the grouped operation.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Cancel the grouped operation.', $exception->getMessage());
        }

        $this->assertNotNull($revision);
        $this->assertDatabaseMissing('asset_versions', ['id' => $revision->id]);
        $this->assertSame($current->id, $asset->fresh()->current_version_id);
        $this->assertSame(1, $asset->fresh()->version);
        Storage::disk('local')->assertMissing($revision->file_path);
        $this->assertSame('published-file', Storage::disk('local')->get($current->file_path));
    }

    public function test_rejection_retains_the_current_file_and_records_feedback(): void
    {
        $asset = Asset::factory()->approved()->create();
        $oldCurrent = $asset->current_version_id;
        $revision = AssetVersion::factory()->for($asset)->pending()->create(['version' => 2]);

        $this->actingAs($asset->client->accountManager)->post('/versions/'.$revision->id.'/reject', [
            'rejection_reason' => 'Please correct the brand colors.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame($oldCurrent, $asset->fresh()->current_version_id);
        $this->assertSame(AssetStatus::Rejected, $revision->fresh()->status);
        $this->assertSame('Please correct the brand colors.', $revision->fresh()->rejection_reason);
        $this->assertTrue($asset->fresh()->isAvailable());
    }

    public function test_rejection_requires_a_useful_reason_and_leaves_the_version_pending(): void
    {
        $asset = Asset::factory()->pending()->create();

        $this->actingAs($asset->client->accountManager)->post('/versions/'.$asset->latestVersion->id.'/reject', [
            'rejection_reason' => 'no',
        ])->assertSessionHasErrors('rejection_reason');

        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
    }

    public function test_a_designer_can_submit_their_latest_draft(): void
    {
        $asset = Asset::factory()->draft()->create();

        $this->actingAs($asset->designer)->post('/versions/'.$asset->latestVersion->id.'/submit')
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
        $this->assertNull($asset->fresh()->current_version_id);
    }

    #[DataProvider('unfinishedVersionStates')]
    public function test_uploading_another_version_before_finishing_the_current_one_returns_useful_validation(AssetStatus $status): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->create(['status' => $status]);

        $this->actingAs($asset->designer)->postJson('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('duplicate-revision.png'),
            'usage_rights' => 'Web campaign.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('file')
            ->assertJsonPath('errors.file.0', 'Finish the current draft or review before uploading another version.');

        $this->assertDatabaseCount('asset_versions', 1);
        $this->assertDatabaseCount('asset_activities', 0);
        $this->assertSame($status, $asset->latestVersion->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function unfinishedVersionStates(): array
    {
        return [
            'draft' => [AssetStatus::Draft],
            'pending review' => [AssetStatus::Pending],
        ];
    }

    public function test_submitting_a_stale_draft_form_explains_that_the_version_is_already_in_review(): void
    {
        $asset = Asset::factory()->pending()->create();

        $this->actingAs($asset->designer)->postJson('/versions/'.$asset->latestVersion->id.'/submit')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('version')
            ->assertJsonPath('errors.version.0', 'Only the latest draft can be submitted for review.');

        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
        $this->assertDatabaseCount('asset_activities', 0);
    }

    public function test_another_designer_cannot_replace_a_file_in_a_shared_project(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $designer = User::factory()->leadDesigner()->create();
        $asset->project->designers()->attach($designer);

        $this->actingAs($designer)->postJson('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('not-owned.png'),
            'usage_rights' => 'Web campaign.',
        ])->assertForbidden();

        $this->assertDatabaseCount('asset_versions', 1);
        $this->assertDatabaseCount('asset_activities', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_clients_cannot_approve_a_version(): void
    {
        $asset = Asset::factory()->pending()->create();
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($representative)->post('/versions/'.$asset->latestVersion->id.'/approve')->assertForbidden();

        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
        $this->assertNull($asset->fresh()->current_version_id);
    }

    public function test_a_reviewer_cannot_approve_their_own_upload(): void
    {
        $asset = Asset::factory()->pending()->create();
        $manager = $asset->client->accountManager;
        $asset->latestVersion->update(['uploaded_by' => $manager->id]);

        $this->actingAs($manager)->post('/versions/'.$asset->latestVersion->id.'/approve')->assertForbidden();

        $this->assertNull($asset->fresh()->current_version_id);
        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
    }

    public function test_approving_an_older_pending_version_returns_422_without_publishing_it(): void
    {
        $asset = Asset::factory()->pending()->create();
        $older = $asset->latestVersion;
        AssetVersion::factory()->for($asset)->pending()->create(['version' => 2]);

        $this->actingAs($asset->client->accountManager)
            ->postJson('/versions/'.$older->id.'/approve')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('version');

        $this->assertNull($asset->fresh()->current_version_id);
        $this->assertSame(AssetStatus::Pending, $older->fresh()->status);
    }

    public function test_expired_rights_cannot_be_approved(): void
    {
        $this->freezeTime();
        $asset = Asset::factory()->pending()->expired()->create();

        $this->actingAs($asset->client->accountManager)
            ->postJson('/versions/'.$asset->latestVersion->id.'/approve')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expires_at');

        $this->assertNull($asset->fresh()->current_version_id);
    }

    public function test_a_missing_file_cannot_be_approved(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->pending()->create();

        $this->actingAs($asset->client->accountManager)
            ->postJson('/versions/'.$asset->latestVersion->id.'/approve')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertNull($asset->fresh()->current_version_id);
        Storage::disk('local')->assertMissing($asset->latestVersion->file_path);
    }

    #[DataProvider('hiddenVersionStates')]
    public function test_clients_cannot_preview_pending_or_superseded_versions(bool $publishRevision): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $oldCurrent = $asset->currentVersion;
        $revision = AssetVersion::factory()->for($asset)->create([
            'version' => 2,
            'status' => $publishRevision ? AssetStatus::Approved : AssetStatus::Pending,
        ]);
        $blocked = $publishRevision ? $oldCurrent : $revision;

        if ($publishRevision) {
            $asset->update(['current_version_id' => $revision->id]);
        }

        Storage::disk('local')->put($blocked->file_path, 'restricted-version-content');
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $response = $this->actingAs($representative)->get('/versions/'.$blocked->id.'/preview');

        $response->assertForbidden()->assertDontSee('restricted-version-content');
        Storage::disk('local')->assertExists($blocked->file_path);
    }

    public static function hiddenVersionStates(): array
    {
        return ['pending replacement' => [false], 'superseded approval' => [true]];
    }

    public function test_archiving_stops_client_distribution_immediately(): void
    {
        $asset = Asset::factory()->approved()->create();
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($asset->client->accountManager)->patch('/assets/'.$asset->id.'/archive')
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNotNull($asset->fresh()->archived_at);
        $this->assertFalse(Asset::visibleTo($representative)->whereKey($asset)->exists());
        $this->assertDatabaseHas('asset_activities', ['asset_id' => $asset->id, 'action' => 'archived']);
    }

    public function test_restoring_an_expired_asset_does_not_make_it_downloadable(): void
    {
        $this->freezeTime();
        $asset = Asset::factory()->approved()->expired()->archived()->create();

        $this->actingAs($asset->client->accountManager)->patch('/assets/'.$asset->id.'/restore')
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNull($asset->fresh()->archived_at);
        $this->assertFalse($asset->fresh()->isAvailable());
    }

    #[DataProvider('privateAssetPaths')]
    public function test_web_routes_block_access_to_another_brands_records_and_files(string $path): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create(['title' => 'Confidential other-brand artwork']);
        Storage::disk('local')->put($asset->currentVersion->file_path, 'confidential-file-contents');
        $representative = User::factory()->clientRep()->create();

        $url = str_replace(['{asset}', '{version}'], [(string) $asset->id, (string) $asset->current_version_id], $path);
        $this->actingAs($representative)->get($url)
            ->assertForbidden()
            ->assertDontSee('Confidential other-brand artwork')
            ->assertDontSee('confidential-file-contents');

        Storage::disk('local')->assertExists($asset->currentVersion->file_path);
    }

    public static function privateAssetPaths(): array
    {
        return [
            'asset details' => ['/assets/{asset}'],
            'download' => ['/assets/{asset}/download'],
            'preview' => ['/versions/{version}/preview'],
        ];
    }
}
