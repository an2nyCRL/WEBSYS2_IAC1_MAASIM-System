<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ManagementDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['holiday'])]
    #[TestWith(['northstar'])]
    #[TestWith(['acme'])]
    public function test_project_search_matches_names_without_exposing_another_managers_work(string $term): void
    {
        $client = Client::factory()->create(['name' => 'Acme Studio']);
        $brand = Brand::factory()->for($client)->create(['name' => 'Northstar']);
        $project = Project::factory()->for($brand)->create(['name' => 'Holiday Launch']);
        $otherClient = Client::factory()->create(['name' => 'Acme Other']);
        $otherBrand = Brand::factory()->for($otherClient)->create(['name' => 'Northstar Other']);
        Project::factory()->for($otherBrand)->create(['name' => 'Holiday Launch']);

        $this->actingAs($project->accountManager)->get('/projects?q='.$term)
            ->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$project->id]);
    }

    public function test_client_search_remains_scoped_and_matches_contact_email_without_case_sensitivity(): void
    {
        $client = Client::factory()->create(['contact_email' => 'Demo@northstar.test']);
        Client::factory()->create(['contact_email' => 'Demo@another.test']);

        $this->actingAs($client->accountManager)->get('/clients?q=demo')
            ->assertOk()
            ->assertViewHas('clients', fn ($clients) => $clients->modelKeys() === [$client->id]);
    }

    public function test_brand_search_keeps_the_selected_client_scope(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create(['name' => 'Northstar Coffee']);
        Brand::factory()->create(['name' => 'Northstar Books']);

        $this->actingAs($admin)->get('/brands?client_id='.$brand->client_id.'&q=northstar')
            ->assertOk()
            ->assertViewHas('brands', fn ($brands) => $brands->modelKeys() === [$brand->id]);
    }

    public function test_tag_search_treats_zero_as_a_search_term(): void
    {
        $admin = User::factory()->admin()->create();
        $tag = Tag::factory()->create(['name' => 'campaign-0']);
        Tag::factory()->create(['name' => 'print-ready']);

        $this->actingAs($admin)->get('/tags?q=0')
            ->assertOk()
            ->assertViewHas('tags', fn ($tags) => $tags->modelKeys() === [$tag->id]);
    }

    public function test_people_search_and_role_filter_work_together(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create(['name' => 'Alex Pending']);
        User::factory()->leadDesigner()->create(['name' => 'Alex Designer']);
        User::factory()->pending()->create(['name' => 'Sam Pending']);

        $this->actingAs($admin)->get('/users?role=pending&q=alex')
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->modelKeys() === [$pending->id])
            ->assertSee('Assign role');
    }

    public function test_a_client_link_prefills_the_brand_form(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        Client::factory()->create();

        $response = $this->actingAs($admin)->get('/brands?client_id='.$client->id.'&create=1')->assertOk();

        $xpath = $this->xpath($response->getContent());
        $this->assertSame(1, $xpath->query('//details[@id="new-brand" and @open]//select[@name="client_id"]/option[@selected and @value="'.$client->id.'"]')->length);
    }

    public function test_a_brand_link_prefills_both_project_ownership_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();
        Brand::factory()->create();

        $response = $this->actingAs($admin)->get('/projects?brand_id='.$brand->id.'&create=1')->assertOk();

        $xpath = $this->xpath($response->getContent());
        $this->assertSame(1, $xpath->query('//details[@id="new-project" and @open]//select[@name="client_id"]/option[@selected and @value="'.$brand->client_id.'"]')->length);
        $this->assertSame(1, $xpath->query('//details[@id="new-project" and @open]//select[@name="brand_id"]/option[@selected and @value="'.$brand->id.'"]')->length);
    }

    #[TestWith(['/brands', 'client_id'])]
    #[TestWith(['/projects', 'client_id'])]
    public function test_context_links_do_not_expose_an_unassigned_client(string $path, string $field): void
    {
        $manager = User::factory()->accountManager()->create();
        $client = Client::factory()->create();

        $this->actingAs($manager)->get($path.'?'.$field.'='.$client->id)->assertNotFound();
    }

    public function test_project_context_does_not_expose_an_unassigned_brand(): void
    {
        $manager = User::factory()->accountManager()->create();
        $brand = Brand::factory()->create();

        $this->actingAs($manager)->get('/projects?brand_id='.$brand->id)->assertNotFound();
    }

    public function test_project_context_rejects_a_brand_from_a_different_client(): void
    {
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();
        $otherClient = Client::factory()->create();

        $this->actingAs($admin)->get('/projects?brand_id='.$brand->id.'&client_id='.$otherClient->id)->assertNotFound();
    }

    public function test_brand_creation_is_hidden_for_a_client_the_manager_can_only_view(): void
    {
        $manager = User::factory()->accountManager()->create();
        Client::factory()->for($manager, 'accountManager')->create();
        $project = Project::factory()->for($manager, 'accountManager')->create();

        $this->actingAs($manager)->get('/brands?client_id='.$project->client_id.'&create=1')
            ->assertOk()
            ->assertSee($project->brand->name)
            ->assertDontSee('id="new-brand"', false);
    }

    public function test_assigned_manager_can_open_the_library_without_project_management_actions(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->accountManager)->get('/projects')
            ->assertOk()
            ->assertSee('Open library')
            ->assertDontSee('Delete project')
            ->assertDontSee('Edit project');
    }

    public function test_admin_project_forms_expose_confirmation_and_explicit_designer_clearing(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->get(route('projects.index'))->assertOk();

        $xpath = $this->xpath($response->getContent());
        $this->assertSame(1, $xpath->query('//form[@action="'.route('projects.destroy', $project).'"]//input[@name="confirm_name" and @required]')->length);
        $this->assertSame(1, $xpath->query('//form[@action="'.route('projects.update', $project).'"]//input[@type="hidden" and @name="designer_ids"]')->length);
    }

    public function test_designers_can_find_remaining_projects_when_the_dashboard_list_is_limited(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $brand = Brand::factory()->create();
        Project::factory()->count(16)->for($brand)->hasAttached($designer, [], 'designers')->create();

        $this->actingAs($designer)->get(route('dashboard'))->assertOk()
            ->assertSee('Showing 15 of 16 projects')
            ->assertSee('Find files in all projects');
        $this->get(route('assets.index'))->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->count() === 16);
    }

    #[TestWith(['/projects?q[]=bad', 'q'])]
    #[TestWith(['/clients?q[]=bad', 'q'])]
    #[TestWith(['/brands?q[]=bad', 'q'])]
    #[TestWith(['/tags?q[]=bad', 'q'])]
    #[TestWith(['/users?role=unknown', 'role'])]
    #[TestWith(['/brands?client_id=0', 'client_id'])]
    #[TestWith(['/projects?brand_id=-1', 'brand_id'])]
    public function test_discovery_filters_reject_malformed_values(string $url, string $field): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson($url)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_creating_a_client_preserves_the_next_step_context(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/clients', ['name' => 'New Client']);

        $client = Client::where('name', 'New Client')->firstOrFail();
        $response->assertRedirect(route('clients.index'))->assertSessionHas('created_client_id', $client->id);
        $this->get('/clients')->assertOk()->assertSee(route('brands.index', ['client_id' => $client->id, 'create' => 1]));
    }

    public function test_creating_a_brand_preserves_the_next_step_context(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();

        $response = $this->actingAs($admin)->post('/brands', ['name' => 'New Brand', 'client_id' => $client->id]);

        $brand = Brand::where('name', 'New Brand')->firstOrFail();
        $response->assertRedirect(route('brands.index'))->assertSessionHas('created_brand_id', $brand->id);
        $this->get('/brands')->assertOk()->assertSee(route('projects.index', ['brand_id' => $brand->id, 'create' => 1]));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
