<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitted_upload_appears_in_assigned_manager_queue_and_both_counters(): void
    {
        Storage::fake('local');
        $manager = User::factory()->accountManager()->create();
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();
        $project->designers()->attach($designer);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Enzo campaign image',
            'file' => UploadedFile::fake()->image('enzo.png'),
            'usage_rights' => 'Brand social campaigns.',
            'submit_for_review' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $asset = Asset::query()->where('title', 'Enzo campaign image')->firstOrFail();
        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->status);
        $this->actingAs($manager)->get('/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['pending'] === 1)
            ->assertViewHas('assignedProjects', fn ($projects) => $projects->modelKeys() === [$project->id]);
        $this->get('/approvals')->assertOk()->assertViewHas('versions',
            fn ($versions) => $versions->pluck('asset_id')->all() === [$asset->id]);
        $this->get('/reports')->assertOk()->assertViewHas('stats',
            fn ($stats) => $stats['total'] === 1 && $stats['uploads'] === 1 && $stats['pending'] === 1);
    }

    public function test_drafts_remain_visible_to_designers_but_do_not_enter_the_review_queue(): void
    {
        Storage::fake('local');
        $manager = User::factory()->accountManager()->create();
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();
        $project->designers()->attach($designer);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Saved draft',
            'file' => UploadedFile::fake()->image('draft.png'),
            'usage_rights' => 'Web use.',
            'submit_for_review' => false,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $asset = Asset::query()->where('title', 'Saved draft')->firstOrFail();
        $this->assertSame(AssetStatus::Draft, $asset->latestVersion->status);
        $this->actingAs($manager)->get('/dashboard')->assertViewHas('stats', fn ($stats) => $stats['pending'] === 0);
        $this->get('/approvals')->assertViewHas('versions', fn ($versions) => $versions->isEmpty());
    }

    public function test_submission_is_blocked_until_an_active_manager_is_assigned_to_the_project(): void
    {
        Storage::fake('local');
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->create(['account_manager_id' => null]);
        $project->designers()->attach($designer);

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'No reviewer available',
            'file' => UploadedFile::fake()->image('submission.png'),
            'usage_rights' => 'Web use.',
            'submit_for_review' => true,
        ])->assertSessionHasErrors('review');
        $this->assertDatabaseMissing('assets', ['title' => 'No reviewer available']);

        $this->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Editable draft',
            'file' => UploadedFile::fake()->image('draft.png'),
            'usage_rights' => 'Web use.',
            'submit_for_review' => false,
        ])->assertSessionHasNoErrors();
        $asset = Asset::query()->where('title', 'Editable draft')->firstOrFail();
        $this->post('/versions/'.$asset->latestVersion->id.'/submit')->assertSessionHasErrors('review');

        $manager = User::factory()->accountManager()->create();
        $project->update(['account_manager_id' => $manager->id]);
        $this->post('/versions/'.$asset->latestVersion->id.'/submit')->assertSessionHasNoErrors();
        $this->assertSame(AssetStatus::Pending, $asset->latestVersion->fresh()->status);
        $this->actingAs($manager)->get('/approvals')->assertViewHas('versions', fn ($v) => $v->count() === 1);
    }

    public function test_pending_revision_does_not_expose_approval_status_to_a_client(): void
    {
        $asset = Asset::factory()->approved()->create();
        AssetVersion::factory()->for($asset)->pending()->create(['version' => 2]);
        $client = User::factory()->clientRep()->create();
        $client->brands()->attach($asset->project->brand);

        $this->actingAs($client)->get('/dashboard')->assertOk()
            ->assertDontSee('Awaiting approval')
            ->assertViewHas('assignedBrands', fn ($brands) => $brands->modelKeys() === [$asset->project->brand_id])
            ->assertViewHas('stats', fn ($stats) => $stats['projects'] === 1 && $stats['brands'] === 1 && $stats['pending'] === 0);
        $this->get('/assets')->assertOk()->assertSee($asset->title);
    }

    public function test_only_latest_pending_versions_are_counted_and_listed_for_review(): void
    {
        $asset = Asset::factory()->pending()->create();
        AssetVersion::factory()->for($asset)->create(['version' => 2, 'status' => AssetStatus::Draft]);
        $manager = $asset->project->accountManager;

        $this->actingAs($manager)->get('/dashboard')->assertViewHas('stats', fn ($stats) => $stats['pending'] === 0);
        $this->get('/approvals')->assertViewHas('versions', fn ($versions) => $versions->isEmpty());
    }

    public function test_upload_reports_count_replacement_versions_under_the_actual_uploader(): void
    {
        $asset = Asset::factory()->approved()->create(['title' => 'Original asset']);
        $enzo = User::factory()->leadDesigner()->create(['name' => 'Enzo']);
        $asset->project->designers()->attach($enzo);
        AssetVersion::factory()->for($asset)->pending()->create([
            'version' => 2,
            'uploaded_by' => $enzo->id,
        ]);

        $this->actingAs(User::factory()->admin()->create())->get('/reports')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1 && $stats['uploads'] === 2 && $stats['pending'] === 1)
            ->assertViewHas('byDesigner', fn ($rows) => $rows->contains(fn ($row) => $row->label === 'Enzo' && $row->total === 1));
    }

    public function test_a_revision_saved_as_draft_keeps_the_published_file_and_reports_its_actual_state(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $publishedId = $asset->current_version_id;

        $this->actingAs($asset->designer)->post('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('revision.png'),
            'usage_rights' => 'Web use.',
            'submit_for_review' => false,
        ])->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'New version saved as a draft. Submit it for review when it is ready.');

        $this->assertSame($publishedId, $asset->fresh()->current_version_id);
        $this->assertSame(AssetStatus::Draft, $asset->fresh()->latestVersion->status);
        $this->assertDatabaseCount('asset_versions', 2);
    }

    public function test_an_inactive_reviewer_blocks_a_submitted_revision_without_storing_a_file(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $asset->project->accountManager->update(['is_active' => false]);
        $publishedId = $asset->current_version_id;

        $this->actingAs($asset->designer)->post('/assets/'.$asset->id.'/versions', [
            'file' => UploadedFile::fake()->image('blocked-revision.png'),
            'usage_rights' => 'Web use.',
            'submit_for_review' => true,
        ])->assertSessionHasErrors('review');

        $this->assertDatabaseCount('asset_versions', 1);
        $this->assertSame($publishedId, $asset->fresh()->current_version_id);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_review_counts_exclude_archived_assets_and_other_managers_projects(): void
    {
        $this->freezeTime();
        $project = Project::factory()->create();
        $pending = Asset::factory()->for($project)->pending()->create();
        Asset::factory()->for($project)->pending()->archived()->create();
        Asset::factory()->pending()->create();

        $this->actingAs($project->accountManager)->get('/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['pending'] === 1);
        $this->get('/approvals')->assertOk()->assertViewHas('versions',
            fn ($versions) => $versions->pluck('asset_id')->all() === [$pending->id]);
        $this->get('/reports')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['pending'] === 1);
    }

    public function test_report_period_includes_revisions_of_older_assets_and_exports_the_same_count(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3)->startOfDay());
        $asset = Asset::factory()->approved()->create(['created_at' => now()->subMonths(6)]);
        $asset->latestVersion->forceFill(['created_at' => now()->subMonths(6)])->save();
        $uploader = User::factory()->leadDesigner()->create(['name' => 'Revision uploader']);
        AssetVersion::factory()->for($asset)->pending()->create([
            'version' => 2,
            'uploaded_by' => $uploader->id,
        ]);
        $period = '?from=2026-12-01&to=2026-12-03';

        $report = $this->actingAs($asset->project->accountManager)->get('/reports'.$period)->assertOk();
        $this->assertSame(0, $report->viewData('stats')['total']);
        $this->assertSame(1, $report->viewData('stats')['uploads']);
        $this->assertSame(1, $report->viewData('stats')['pending']);
        $report->assertViewHas('byDesigner', fn ($rows) => $rows->count() === 1 && $rows->first()->label === 'Revision uploader' && $rows->first()->total === 1);
        $response = $this->get('/reports/export'.$period)->assertOk()->assertDownload();
        $this->assertStringContainsString('Summary,"File uploads",1', $response->streamedContent());
        $this->assertStringContainsString('Designer,"Revision uploader",1', $response->streamedContent());
    }

    public function test_client_assignment_summary_does_not_disclose_unreleased_projects(): void
    {
        $asset = Asset::factory()->approved()->create();
        $hidden = Project::factory()->for($asset->client)->for($asset->project->brand)->create(['name' => 'Unreleased campaign']);
        Asset::factory()->for($hidden)->pending()->create();
        $client = User::factory()->clientRep()->create();
        $client->brands()->attach($asset->project->brand);

        $this->actingAs($client)->get('/dashboard')->assertOk()
            ->assertViewHas('assignedProjectCount', 1)
            ->assertViewHas('assignedProjects', fn ($projects) => $projects->modelKeys() === [$asset->project_id])
            ->assertDontSee('Unreleased campaign');
        $this->get('/assets')->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$asset->project_id])
            ->assertDontSee('Unreleased campaign');
    }

    public function test_upload_shortcuts_only_select_a_project_the_designer_can_access(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $assigned = Project::factory()->create();
        $assigned->designers()->attach($designer);
        $other = Project::factory()->create();

        $this->actingAs($designer)->get('/assets/create?project_id='.$assigned->id)->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$assigned->id]);
        $this->get('/assets/create?project_id='.$other->id)->assertNotFound();
    }

    public function test_ready_to_share_filter_matches_dashboard_with_a_pending_replacement(): void
    {
        $asset = Asset::factory()->approved()->create();
        AssetVersion::factory()->for($asset)->pending()->create(['version' => 2, 'mime_type' => 'application/pdf', 'file_type' => 'pdf']);
        Asset::factory()->for($asset->project)->pending()->create();
        Asset::factory()->for($asset->project)->approved()->expired()->create();
        Asset::factory()->for($asset->project)->approved()->archived()->create();

        $this->actingAs($asset->project->accountManager)->get('/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['approved'] === 1);
        $this->get('/assets?status=available')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$asset->id]);
        $this->get('/assets?status=pending')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->total() === 2);
        $this->get('/assets?status=available&type=image')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$asset->id]);
        $this->get('/assets?status=available&type=document')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->isEmpty());
    }

    public function test_library_shortcut_counts_exclude_archived_assets(): void
    {
        $tag = Tag::factory()->create();
        $asset = Asset::factory()->approved()->hasAttached($tag)->create();
        Asset::factory()->for($asset->project)->approved()->archived()->hasAttached($tag)->create();

        $this->actingAs($asset->project->accountManager)->get('/projects')->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->count() === 1 && $projects->first()->assets_count === 1);
        $this->get('/assets?project_id='.$asset->project_id)->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$asset->id]);
        $this->get('/tags')->assertOk()
            ->assertViewHas('tags', fn ($tags) => $tags->first()->assets_count === 1);
        $this->get('/clients')->assertOk()
            ->assertViewHas('clients', fn ($clients) => $clients->first()->assets_count === 1);
    }

    public function test_administrator_dashboard_shows_projects_with_its_total_count(): void
    {
        Project::factory()->count(16)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertViewHas('assignedProjectCount', 16)
            ->assertViewHas('assignedProjects', fn ($projects) => $projects->count() === 15);
    }
}
