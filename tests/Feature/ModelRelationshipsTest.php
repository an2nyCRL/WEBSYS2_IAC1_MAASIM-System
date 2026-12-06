<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_assets_remain_isolated_when_a_designer_works_for_two_clients(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $first = Asset::factory()->for($designer, 'designer')->create();
        $second = Asset::factory()->for($designer, 'designer')->create();

        $this->assertSame([$first->id], $first->client->assets()->pluck('assets.id')->all());
        $this->assertSame([$second->id], $second->client->assets()->pluck('assets.id')->all());
        $this->assertSame(2, $designer->projects()->count());
    }

    public function test_client_designer_asset_has_many_through_follows_the_proposal_path(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $designer = User::factory()->leadDesigner()->create(['client_id' => $client->id]);
        $outsider = User::factory()->leadDesigner()->create(['client_id' => $otherClient->id]);

        $project = Project::factory()->for($client)->for(Brand::factory()->for($client))->create();
        $otherProject = Project::factory()->for($otherClient)->for(Brand::factory()->for($otherClient))->create();

        $own = Asset::factory()->for($project)->for($client)->for($designer, 'designer')->create();
        Asset::factory()->for($otherProject)->for($otherClient)->for($outsider, 'designer')->create();
        // A home designer's work for another client must not leak into this client's path.
        Asset::factory()->for($otherProject)->for($otherClient)->for($designer, 'designer')->create();

        $this->assertSame([$own->id], $client->designerAssets()->pluck('assets.id')->all());
        $this->assertSame(1, $client->designers()->count());
    }

    public function test_tags_can_be_shared_by_assets_and_each_asset_can_have_multiple_tags(): void
    {
        $shared = Tag::factory()->create(['name' => '  PRINT-READY ']);
        $season = Tag::factory()->create(['name' => 'Q3 Campaign']);
        $first = Asset::factory()->hasAttached([$shared, $season])->create();
        $second = Asset::factory()->hasAttached($shared)->create();

        $this->assertSame(2, $first->tags()->count());
        $this->assertSame(2, $shared->assets()->count());
        $this->assertSame('print-ready', $shared->name);
        $this->assertDatabaseHas('asset_tag', ['asset_id' => $second->id, 'tag_id' => $shared->id]);
    }

    public function test_brand_assignments_do_not_grant_access_to_another_brand_of_the_same_client(): void
    {
        $client = Client::factory()->create();
        $allowedBrand = Brand::factory()->for($client)->create();
        $hiddenBrand = Brand::factory()->for($client)->create();
        $representative = User::factory()->clientRep()->create(['client_id' => $client->id]);
        $representative->brands()->attach($allowedBrand);
        $allowed = Asset::factory()->for(Project::factory()->for($allowedBrand)->for($client))->approved()->create();
        $hidden = Asset::factory()->for(Project::factory()->for($hiddenBrand)->for($client))->approved()->create();

        $this->assertSame([$allowed->id], Asset::visibleTo($representative)->pluck('id')->all());
        $this->assertFalse(Asset::visibleTo($representative)->whereKey($hidden)->exists());
    }

    public function test_client_assets_are_reached_through_all_of_the_clients_projects(): void
    {
        $client = Client::factory()->create();
        $firstProject = Project::factory()->for($client)->create();
        $secondProject = Project::factory()->for($client)->create();
        $first = Asset::factory()->for($firstProject)->for($client)->create();
        $second = Asset::factory()->for($secondProject)->for($client)->create();
        $unrelated = Asset::factory()->create();

        $ids = $client->assets()->pluck('assets.id')->all();
        sort($ids);

        $this->assertSame([$first->id, $second->id], $ids);
        $this->assertNotContains($unrelated->id, $ids);
    }
}
