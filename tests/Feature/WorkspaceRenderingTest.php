<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_pages_render_populated_workspace_data(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->approved()->create(['title' => 'Workspace Rendering Campaign']);
        $tag = Tag::factory()->create(['name' => 'campaign-review']);
        $asset->tags()->attach($tag);
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $developer->createToken('Rendering integration', ['assets:read']);
        $this->actingAs($admin);

        foreach ([
            '/dashboard' => $asset->title,
            '/assets' => $asset->title,
            '/assets/'.$asset->id => $asset->title,
            '/clients' => $asset->client->name,
            '/brands' => $asset->project->brand->name,
            '/projects' => $asset->project->name,
            '/users' => $developer->email,
            '/tags' => $tag->name,
            '/reports' => $asset->client->name,
            '/tokens' => 'Rendering integration',
            '/profile' => $admin->name,
        ] as $path => $expectedText) {
            $this->get($path)->assertOk()->assertSee($expectedText);
        }
    }

    public function test_review_controls_are_visible_to_the_assigned_manager_only(): void
    {
        $manager = User::factory()->accountManager()->create();
        $asset = Asset::factory()->pending()->create();
        $asset->client->update(['account_manager_id' => $manager->id]);
        $asset->project->update(['account_manager_id' => $manager->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($manager)->get('/approvals')->assertOk()->assertSee($asset->title);
        $this->get('/assets/'.$asset->id)->assertOk()->assertSee('Approve version')->assertSee('Return for revision');
        $this->get('/clients')->assertOk()->assertDontSee('id="new-client"', false);
        $this->actingAs($admin)->get('/assets/'.$asset->id)->assertOk()->assertDontSee('Approve version');
    }

    public function test_designers_receive_upload_and_draft_repair_controls(): void
    {
        $this->freezeTime();
        $asset = Asset::factory()->draft()->create();
        $expiryDate = now()->addMonth()->toDateString();
        $asset->latestVersion->update(['expires_at' => now()->addMonth()->endOfDay()]);
        $tag = Tag::factory()->create(['name' => 'print-ready']);
        $asset->tags()->attach($tag);
        $this->actingAs($asset->designer);

        $this->get('/assets/create')->assertOk()->assertSee('name="file"', false)->assertSee('multipart/form-data', false)
            ->assertSee('name="expires_at" type="date"', false)->assertSee('print-ready');
        $this->get('/assets/'.$asset->id.'/edit')->assertOk()->assertSee('name="draft_version_id"', false)
            ->assertSee('name="expires_at" type="date"', false)->assertSee('value="'.$expiryDate.'"', false)
            ->assertSee($asset->latestVersion->original_name);
        $this->get('/assets/'.$asset->id)->assertOk()->assertSee('Submit for review');
    }

    public function test_external_asset_pages_show_the_current_file_without_pending_revision_details(): void
    {
        $asset = Asset::factory()->approved()->create();
        $publishedName = $asset->currentVersion->original_name;
        AssetVersion::factory()->for($asset)->pending()->create(['version' => 2, 'original_name' => 'confidential-pending-revision.png']);
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($representative)->get('/assets/'.$asset->id)
            ->assertOk()->assertSee($publishedName)->assertSee('Download approved')
            ->assertDontSee('confidential-pending-revision.png')->assertDontSee('Approve version')->assertDontSee('Upload a new version');
    }

    public function test_an_unassigned_account_gets_onboarding_instead_of_creative_management_controls(): void
    {
        $pending = User::factory()->create();

        $this->actingAs($pending)->get('/dashboard')->assertOk()->assertSee('Your account is waiting for access.')->assertDontSee('Upload asset');
    }

    public function test_developers_can_render_their_token_management_page(): void
    {
        $asset = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $developer->createToken('Personal delivery token', ['assets:read', 'assets:download']);

        $this->actingAs($developer)->get('/tokens')->assertOk()->assertSee('Personal delivery token')->assertSee('Create token')->assertDontSee('Select an integration');
    }

    public function test_client_library_omits_brand_and_status_filters_while_staff_keep_them(): void
    {
        $asset = Asset::factory()->approved()->create();
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($representative)->get('/assets')->assertOk()->assertSee($asset->title)
            ->assertDontSee('id="filter-brand"', false)->assertDontSee('id="filter-status"', false)
            ->assertSee('id="filter-project"', false)->assertSee('id="filter-type"', false);
        $this->actingAs($asset->project->accountManager)->get('/assets')->assertOk()
            ->assertSee('id="filter-brand"', false)->assertSee('id="filter-status"', false);
    }

    public function test_developer_workspace_has_api_guidance_without_web_library_links(): void
    {
        $asset = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);

        $this->actingAs($developer)->get('/dashboard')->assertOk()
            ->assertSee('Your API workspace.')->assertSee('Manage API access')
            ->assertSee($asset->project->brand->name)->assertSee('GET /api/assets')
            ->assertDontSee('href="'.route('assets.index').'"', false)
            ->assertDontSee('Find an asset')->assertDontSee('Recently added')->assertDontSee($asset->title);
        $this->get('/tokens')->assertOk()->assertSee('Create token')
            ->assertDontSee('href="'.route('assets.index').'"', false)->assertDontSee('Find an asset');
    }

    public function test_invalid_project_edit_retains_manager_selection_only_in_the_edited_row(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $originalManagerId = $project->account_manager_id;
        $replacement = User::factory()->accountManager()->create();

        $this->actingAs($admin)->from('/projects')->patch('/projects/'.$project->id, [
            '_editing' => 'projects-'.$project->id,
            'client_id' => $project->client_id,
            'brand_id' => $project->brand_id,
            'name' => '',
            'account_manager_id' => (string) $replacement->id,
        ])->assertRedirect('/projects')->assertSessionHasErrors('name');

        $response = $this->get('/projects')->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame(1, $xpath->query('//details[@open]//select[@id="project-manager-'.$project->id.'"]/option[@selected and @value="'.$replacement->id.'"]')->length);
        $this->assertSame(0, $xpath->query('//select[@id="project-manager"]/option[@selected and @value!=""]')->length);
        $this->assertSame($originalManagerId, $project->fresh()->account_manager_id);
    }

    public function test_project_manager_sees_assignment_without_controls_for_shared_client_or_brand(): void
    {
        $manager = User::factory()->accountManager()->create();
        $project = Project::factory()->create(['account_manager_id' => $manager->id]);

        $this->actingAs($manager)->get('/projects')->assertOk()->assertSee($project->name)
            ->assertSee('Project account manager')->assertDontSee('Edit project')
            ->assertDontSee('name="account_manager_id"', false)->assertDontSee('id="new-project"', false);
        $this->get('/clients')->assertOk()->assertSee($project->client->name)
            ->assertSee('Project access only')->assertDontSee('Edit account');
        $this->get('/brands')->assertOk()->assertSee($project->brand->name)
            ->assertSee('Project access only')->assertDontSee('Edit brand')->assertDontSee('id="new-brand"', false);
    }

    public function test_token_creation_accepts_values_serialized_by_an_html_form(): void
    {
        $asset = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/tokens', [
            'integration_user_id' => (string) $developer->id,
            'name' => 'Browser integration',
            'abilities' => ['assets:read', 'assets:download'],
            'expires_in' => '30',
        ])->assertRedirect('/tokens')->assertSessionHas('token')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $developer->id,
            'name' => 'Browser integration',
        ]);
    }

    public function test_asset_activity_is_escaped_and_visible_only_to_internal_staff(): void
    {
        $asset = Asset::factory()->approved()->create();
        $description = 'Internal review <script>alert("private")</script>';
        $asset->activities()->create([
            'user_id' => $asset->user_id,
            'action' => 'metadata_updated',
            'description' => $description,
        ]);
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($asset->designer)->get('/assets/'.$asset->id)
            ->assertOk()->assertSee('Activity history')->assertSee($description)->assertDontSee($description, false);
        $this->actingAs($representative)->get('/assets/'.$asset->id)
            ->assertOk()->assertDontSee('Activity history')->assertDontSee('Internal review');
    }

    public function test_review_controls_target_only_the_latest_pending_version(): void
    {
        $asset = Asset::factory()->pending()->create();
        $older = $asset->latestVersion;
        $latest = AssetVersion::factory()->for($asset)->pending()->create(['version' => 2]);
        $manager = $asset->project->accountManager;

        $this->actingAs($manager)->get('/assets/'.$asset->id)
            ->assertOk()
            ->assertSee(route('versions.approve', $latest), false)
            ->assertSee(route('versions.reject', $latest), false)
            ->assertDontSee(route('versions.approve', $older), false)
            ->assertDontSee(route('versions.reject', $older), false);
    }

    public function test_cleared_tags_stay_unchecked_after_an_invalid_asset_edit(): void
    {
        $asset = Asset::factory()->draft()->create();
        $tag = Tag::factory()->create();
        $asset->tags()->attach($tag);
        $editPath = '/assets/'.$asset->id.'/edit';

        $this->actingAs($asset->designer)->from($editPath)->patch('/assets/'.$asset->id, [
            'title' => '',
        ])->assertSessionHasErrors('title')->assertRedirect($editPath);

        $this->get($editPath)->assertOk()
            ->assertSee('name="tags[]" value="'.$tag->id.'"', false)
            ->assertDontSee('name="tags[]" value="'.$tag->id.'" checked', false);
        $this->assertTrue($asset->fresh()->tags->contains($tag));
    }

    public function test_invalid_inline_user_edits_reopen_the_row_without_populating_the_create_form(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin)->from('/users')->patch('/users/'.$member->id, [
            '_editing' => 'users-'.$member->id,
            'name' => 'Retain this edited name',
            'email' => $admin->email,
            'role' => 'pending',
            'is_active' => '1',
        ])->assertSessionHasErrors('email')->assertRedirect('/users');

        $response = $this->get('/users')->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame(1, $xpath->query('//details[@open]//input[@id="member-name-'.$member->id.'"]')->length);
        $this->assertSame('Retain this edited name', $document->getElementById('member-name-'.$member->id)->getAttribute('value'));
        $this->assertSame('', $document->getElementById('person-name')->getAttribute('value'));
        $this->assertSame($member->name, $member->fresh()->name);
    }

    public function test_pdf_asset_pages_offer_an_authorized_link_when_inline_viewing_is_unavailable(): void
    {
        $asset = Asset::factory()->approved()->create([
            'file_path' => 'assets/factory/brand-guide.pdf',
            'file_type' => 'pdf',
            'mime_type' => 'application/pdf',
        ]);
        $representative = User::factory()->clientRep()->create();
        $representative->brands()->attach($asset->project->brand);

        $this->actingAs($representative)->get('/assets/'.$asset->id)
            ->assertOk()->assertSee('Open PDF')->assertSee('Download approved')
            ->assertSee('This browser cannot display the PDF here.')
            ->assertSee(route('versions.preview', $asset->currentVersion), false);
    }
}
