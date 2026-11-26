<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WebInputValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_search_treats_zero_as_a_search_term(): void
    {
        $admin = User::factory()->admin()->create();
        $matching = Asset::factory()->create(['title' => 'Campaign 0', 'description' => 'Numbered campaign']);
        Asset::factory()->create(['title' => 'Different campaign', 'description' => 'Unrelated artwork']);

        $this->actingAs($admin)->get('/assets?q=0')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$matching->id]);
    }

    #[TestWith(['/assets'])]
    #[TestWith(['/approvals'])]
    #[TestWith(['/clients'])]
    #[TestWith(['/brands'])]
    #[TestWith(['/projects'])]
    #[TestWith(['/users'])]
    #[TestWith(['/tags'])]
    #[TestWith(['/tokens'])]
    public function test_paginated_pages_reject_a_malformed_page_number(string $path): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson($path.'?page[]=1')
            ->assertUnprocessable()->assertJsonValidationErrors('page');
    }

    #[TestWith(['client_id'])]
    #[TestWith(['brand_id'])]
    #[TestWith(['project_id'])]
    #[TestWith(['tag_id'])]
    public function test_asset_filters_reject_nonpositive_identifiers(string $filter): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/assets?'.$filter.'=0')
            ->assertUnprocessable()->assertJsonValidationErrors($filter);
    }

    public function test_tag_creation_rejects_an_array_name_without_a_server_error(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/tags', ['name' => ['invalid'], 'type' => 'general'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_tag_edit_rejects_an_array_name_and_keeps_the_existing_tag(): void
    {
        $admin = User::factory()->admin()->create();
        $tag = Tag::factory()->create(['name' => 'print-ready', 'type' => 'general']);

        $this->actingAs($admin)->patchJson('/tags/'.$tag->id, ['name' => ['invalid'], 'type' => 'general'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertSame('print-ready', $tag->fresh()->name);
    }

    public function test_tag_asset_counts_respect_the_managers_client_assignments(): void
    {
        $manager = User::factory()->accountManager()->create();
        $client = Client::factory()->create(['account_manager_id' => $manager->id]);
        $brand = Brand::factory()->for($client)->create();
        $project = Project::factory()->for($brand)->create();
        $tag = Tag::factory()->create();
        Asset::factory()->for($project)->hasAttached($tag)->create();
        Asset::factory()->hasAttached($tag)->create();

        $this->actingAs($manager)->get('/tags')->assertOk()
            ->assertViewHas('tags', fn ($tags) => $tags->firstWhere('id', $tag->id)->assets_count === 1);
    }
}
