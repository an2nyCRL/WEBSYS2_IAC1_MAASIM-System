<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Services\AssetWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AssetUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_upload_creates_a_private_pending_version_and_ignores_forged_ownership(): void
    {
        Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $tag = Tag::factory()->create();
        $other = Project::factory()->create();

        $response = $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'New launch artwork',
            'description' => 'An original campaign banner.',
            'tags' => [$tag->id],
            'file' => UploadedFile::fake()->image('launch.png', 100, 100),
            'usage_rights' => 'Web and print use for this campaign.',
            'submit_for_review' => true,
            'client_id' => $other->client_id,
            'user_id' => $other->client->account_manager_id,
            'status' => 'approved',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $asset = Asset::firstOrFail();
        $version = $asset->latestVersion;
        $this->assertSame($project->client_id, $asset->client_id);
        $this->assertSame($designer->id, $asset->user_id);
        $this->assertSame(AssetStatus::Pending, $version->status);
        $this->assertNull($asset->current_version_id);
        $this->assertSame(1, $asset->tags()->count());
        Storage::disk('local')->assertExists($version->file_path);
        $this->assertDatabaseHas('asset_activities', ['asset_id' => $asset->id, 'action' => 'submitted']);
    }

    public function test_non_designers_cannot_upload_assets(): void
    {
        Storage::fake('local');
        $client = User::factory()->clientRep()->create();
        $project = Project::factory()->create();

        $this->actingAs($client)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Unauthorized upload',
            'file' => UploadedFile::fake()->image('image.png'),
            'usage_rights' => 'Web.',
        ])->assertForbidden();

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_designers_cannot_upload_into_an_unassigned_project(): void
    {
        Storage::fake('local');
        $designer = User::factory()->leadDesigner()->create();
        $unassignedProject = Project::factory()->create();

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $unassignedProject->id,
            'title' => 'Wrong project',
            'file' => UploadedFile::fake()->image('image.png'),
            'usage_rights' => 'Web.',
        ])->assertNotFound();

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_rejects_executable_files(): void
    {
        Storage::fake('local');
        [$designer, $project] = $this->assignedProject();

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Invalid file',
            'file' => UploadedFile::fake()->create('script.php', 4, 'application/x-php'),
            'usage_rights' => 'Web.',
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_rejects_files_larger_than_fifty_megabytes(): void
    {
        Storage::fake('local');
        [$designer, $project] = $this->assignedProject();

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Too large',
            'file' => UploadedFile::fake()->image('huge.png')->size(51201),
            'usage_rights' => 'Web.',
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_rejects_pdf_content_disguised_with_a_png_extension(): void
    {
        Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $backingFile = UploadedFile::fake()->createWithContent('source.pdf', file_get_contents(database_path('seed-assets/northstar-brand-guide.pdf')));
        $file = new UploadedFile($backingFile->getPathname(), 'disguised.png', null, null, true);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Mismatched file',
            'file' => $file,
            'usage_rights' => 'Web.',
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_rejects_usage_rights_that_have_already_expired(): void
    {
        Storage::fake('local');
        $this->freezeTime();
        [$designer, $project] = $this->assignedProject();

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Expired file',
            'file' => UploadedFile::fake()->image('image.png'),
            'usage_rights' => 'Web.',
            'expires_at' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Asset::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_rolling_back_a_parent_transaction_removes_a_new_assets_uploaded_file(): void
    {
        Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $created = null;

        try {
            DB::transaction(function () use ($designer, $project, &$created): void {
                $created = app(AssetWorkflow::class)->create($designer, [
                    'project_id' => $project->id,
                    'title' => 'Rolled back upload',
                    'usage_rights' => 'Campaign permission.',
                ], UploadedFile::fake()->image('cancelled.png'));

                throw new RuntimeException('Cancel the grouped operation.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Cancel the grouped operation.', $exception->getMessage());
        }

        $this->assertNotNull($created);
        $this->assertDatabaseMissing('assets', ['id' => $created->id]);
        $this->assertDatabaseMissing('asset_versions', ['asset_id' => $created->id]);
        Storage::disk('local')->assertMissing($created->latestVersion->file_path);
    }

    public function test_revoking_a_project_assignment_during_file_storage_prevents_the_asset_from_being_created(): void
    {
        $disk = Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $storage = Mockery::mock($disk);
        $storage->shouldReceive('putFileAs')->once()->andReturnUsing(function (...$arguments) use ($disk, $project, $designer): string {
            $path = $disk->putFileAs(...$arguments);
            $project->designers()->detach($designer);

            return $path;
        });
        Storage::set('local', $storage);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Revoked while uploading',
            'file' => UploadedFile::fake()->image('slow-upload.png'),
            'usage_rights' => 'Campaign permission.',
        ])->assertNotFound();

        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('asset_versions', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_an_asset_uses_the_projects_current_client_if_the_project_moves_during_file_storage(): void
    {
        $disk = Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $destination = Project::factory()->create();
        $storage = Mockery::mock($disk);
        $storage->shouldReceive('putFileAs')->once()->andReturnUsing(function (...$arguments) use ($disk, $project, $destination): string {
            $path = $disk->putFileAs(...$arguments);
            $project->update(['client_id' => $destination->client_id, 'brand_id' => $destination->brand_id]);

            return $path;
        });
        Storage::set('local', $storage);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Project moved while uploading',
            'file' => UploadedFile::fake()->image('slow-upload.png'),
            'usage_rights' => 'Campaign permission.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $asset = Asset::firstOrFail();
        $this->assertSame($destination->client_id, $asset->client_id);
        $this->assertSame($project->id, $asset->project_id);
        $this->assertSame($destination->brand_id, $asset->project->brand_id);
        $disk->assertExists($asset->latestVersion->file_path);
    }

    public function test_deactivating_a_designer_during_storage_cancels_the_new_asset_and_cleans_up_the_file(): void
    {
        $disk = Storage::fake('local');
        [$designer, $project] = $this->assignedProject();
        $storage = Mockery::mock($disk);
        $storage->shouldReceive('putFileAs')->once()->andReturnUsing(function (...$arguments) use ($disk, $designer): string {
            $path = $disk->putFileAs(...$arguments);
            User::query()->whereKey($designer->id)->update(['is_active' => false]);

            return $path;
        });
        Storage::set('local', $storage);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Deactivated during upload',
            'file' => UploadedFile::fake()->image('cancelled.png'),
            'usage_rights' => 'Campaign permission.',
        ])->assertForbidden();

        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('asset_versions', 0);
        $this->assertDatabaseCount('asset_activities', 0);
        $this->assertSame([], $disk->allFiles());
    }

    /** @return array{User, Project} */
    private function assignedProject(): array
    {
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->create();
        $project->designers()->attach($designer);

        return [$designer, $project];
    }
}
