<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SimplifiedAssetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_can_update_and_submit_a_draft_in_one_action_without_replacing_the_published_version(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $published = $asset->currentVersion;
        $draft = AssetVersion::factory()->for($asset)->create(['version' => 2]);
        $tag = Tag::factory()->create();
        Storage::disk('local')->put($published->file_path, 'published file');

        $this->actingAs($asset->designer)->patch('/assets/'.$asset->id, [
            'title' => 'Revised campaign artwork',
            'draft_version_id' => $draft->id,
            'usage_rights' => 'Brand website only.',
            'file' => UploadedFile::fake()->image('updated.png'),
            'tags' => [$tag->id],
            'submit_for_review' => '1',
        ])->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Draft updated and submitted for review.');

        $this->assertSame('Revised campaign artwork', $asset->fresh()->title);
        $this->assertSame(AssetStatus::Pending, $draft->fresh()->status);
        $this->assertSame('Brand website only.', $draft->fresh()->usage_rights);
        $this->assertSame([$tag->id], $asset->tags()->pluck('tags.id')->all());
        $this->assertSame($published->id, $asset->fresh()->current_version_id);
        $this->assertDatabaseCount('asset_versions', 2);
        $this->assertDatabaseHas('asset_activities', ['asset_version_id' => $draft->id, 'action' => 'submitted']);
        Storage::disk('local')->assertExists($draft->fresh()->file_path);
        $this->assertSame('published file', Storage::disk('local')->get($published->file_path));
    }

    public function test_failed_submission_preserves_the_draft_and_removes_the_attempted_replacement_file(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->draft()->create(['title' => 'Original draft']);
        $asset->project->update(['account_manager_id' => null]);
        $draft = $asset->latestVersion;
        $originalRights = $draft->usage_rights;
        Storage::disk('local')->put($draft->file_path, 'original file');

        $this->actingAs($asset->designer)->from('/assets/'.$asset->id.'/edit')->patch('/assets/'.$asset->id, [
            'title' => 'Attempted change',
            'draft_version_id' => $draft->id,
            'usage_rights' => 'Attempted rights change.',
            'file' => UploadedFile::fake()->image('attempt.png'),
            'submit_for_review' => '1',
        ])->assertRedirect('/assets/'.$asset->id.'/edit')->assertSessionHasErrors('review');

        $this->assertSame('Original draft', $asset->fresh()->title);
        $this->assertSame(AssetStatus::Draft, $draft->fresh()->status);
        $this->assertSame($originalRights, $draft->fresh()->usage_rights);
        $this->assertSame($draft->file_path, $draft->fresh()->file_path);
        $this->assertSame([$draft->file_path], Storage::disk('local')->allFiles());
        $this->assertSame('original file', Storage::disk('local')->get($draft->file_path));
        $this->assertDatabaseMissing('asset_activities', ['asset_id' => $asset->id, 'action' => 'submitted']);
    }

    public function test_save_and_submit_requires_the_current_draft_to_be_selected(): void
    {
        $asset = Asset::factory()->approved()->create(['title' => 'Published artwork']);

        $this->actingAs($asset->designer)->patchJson('/assets/'.$asset->id, [
            'title' => 'Unexpected change',
            'submit_for_review' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors('submit_for_review');

        $this->assertSame('Published artwork', $asset->fresh()->title);
        $this->assertSame(AssetStatus::Approved, $asset->latestVersion->fresh()->status);
    }

    public function test_another_assigned_designer_cannot_submit_someone_elses_draft_through_edit(): void
    {
        $asset = Asset::factory()->draft()->create(['title' => 'Owners draft']);
        $otherDesigner = User::factory()->leadDesigner()->create();
        $asset->project->designers()->attach($otherDesigner);

        $this->actingAs($otherDesigner)->patch('/assets/'.$asset->id, [
            'title' => 'Changed by another designer',
            'draft_version_id' => $asset->latestVersion->id,
            'usage_rights' => 'Web only.',
            'submit_for_review' => '1',
        ])->assertForbidden();

        $this->assertSame('Owners draft', $asset->fresh()->title);
        $this->assertSame(AssetStatus::Draft, $asset->latestVersion->fresh()->status);
    }

    #[TestWith([1, 1])]
    #[TestWith([2, 0])]
    public function test_upload_selects_a_project_automatically_only_when_there_is_one_choice(int $projectCount, int $selectedCount): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $projects = Project::factory()->count($projectCount)->create();
        $designer->projects()->attach($projects->modelKeys());

        $response = $this->actingAs($designer)->get('/assets/create')->assertOk();

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertSame($selectedCount, $xpath->query('//select[@id="project-id"]/option[@selected and @value!=""]')->length);
    }

    public function test_approval_search_matches_asset_or_project_name_without_showing_other_managers_work(): void
    {
        $manager = User::factory()->accountManager()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create(['name' => 'Spring work']);
        $matchingTitle = Asset::factory()->for($project)->pending()->create(['title' => 'Launch artwork']);
        Asset::factory()->for($project)->pending()->create(['title' => 'Unrelated artwork']);
        Asset::factory()->for($project)->draft()->create(['title' => 'Launch draft']);
        $otherProject = Project::factory()->for($manager, 'accountManager')->create(['name' => 'Launch project']);
        $matchingProject = Asset::factory()->for($otherProject)->pending()->create(['title' => 'Another design']);
        Asset::factory()->pending()->create(['title' => 'Launch from another account']);

        $this->actingAs($manager)->get('/approvals?q=launch')->assertOk()
            ->assertViewHas('versions', fn ($versions) => $versions->pluck('asset_id')->all() === [$matchingTitle->id, $matchingProject->id])
            ->assertSee('Launch artwork')->assertSee('Another design')->assertDontSee('Launch from another account');
    }

    public function test_approval_search_rejects_overlong_values(): void
    {
        $manager = User::factory()->accountManager()->create();

        $this->actingAs($manager)->get('/approvals?q='.str_repeat('a', 121))->assertSessionHasErrors('q');
    }

    public function test_library_search_ignores_capitalization_and_keeps_project_access_scoped(): void
    {
        $project = Project::factory()->create();
        $match = Asset::factory()->for($project)->create(['title' => 'SUMMER Artwork']);
        Asset::factory()->create(['title' => 'SUMMER from another project']);

        $this->actingAs($project->accountManager)->get('/assets?q=summer')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$match->id]);
    }

    #[TestWith(['create', true])]
    #[TestWith(['create', false])]
    #[TestWith(['edit', true])]
    #[TestWith(['edit', false])]
    #[TestWith(['version', true])]
    #[TestWith(['version', false])]
    public function test_the_default_submit_action_stays_available_with_or_without_a_reviewer(string $page, bool $reviewerActive): void
    {
        $asset = $page === 'version'
            ? Asset::factory()->approved()->create()
            : Asset::factory()->draft()->create();
        $asset->project->accountManager->update(['is_active' => $reviewerActive]);
        $path = match ($page) {
            'create' => '/assets/create',
            'edit' => '/assets/'.$asset->id.'/edit',
            'version' => '/assets/'.$asset->id,
        };
        $action = match ($page) {
            'create' => route('assets.store'),
            'edit' => route('assets.update', $asset),
            'version' => route('assets.versions.store', $asset),
        };

        $response = $this->actingAs($asset->designer)->get($path)->assertOk();

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $defaultAction = $xpath->query('(//form[@action="'.$action.'"]//button[@type="submit"])[1]')->item(0);
        $this->assertNotNull($defaultAction);
        $this->assertFalse($defaultAction->hasAttribute('disabled'));
        $this->assertSame($reviewerActive ? '1' : '0', $defaultAction->getAttribute('value'));
        if (! $reviewerActive) {
            $this->assertSame('Save draft', trim($defaultAction->textContent));
        }
    }
}
