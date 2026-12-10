<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssetDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_filters_show_only_tags_on_their_available_approved_assets(): void
    {
        $this->freezeTime();
        $visibleTag = Tag::factory()->create(['name' => 'approved-campaign']);
        $visible = Asset::factory()->approved()->hasAttached($visibleTag)->create();
        $client = User::factory()->clientRep()->create();
        $client->brands()->attach($visible->project->brand);
        Asset::factory()->for($visible->project)->pending()->hasAttached(Tag::factory()->state(['name' => 'unreleased-launch']))->create();
        Asset::factory()->for($visible->project)->approved()->expired()->hasAttached(Tag::factory()->state(['name' => 'expired-campaign']))->create();
        Asset::factory()->for($visible->project)->approved()->archived()->hasAttached(Tag::factory()->state(['name' => 'withdrawn-campaign']))->create();
        Asset::factory()->approved()->hasAttached(Tag::factory()->state(['name' => 'other-client-secret']))->create();
        Tag::factory()->create(['name' => 'internal-planning']);

        $this->actingAs($client)->get('/assets')->assertOk()
            ->assertViewHas('tags', fn ($tags) => $tags->modelKeys() === [$visibleTag->id])
            ->assertSee('approved-campaign')
            ->assertDontSee('unreleased-launch')
            ->assertDontSee('expired-campaign')
            ->assertDontSee('withdrawn-campaign')
            ->assertDontSee('other-client-secret')
            ->assertDontSee('internal-planning');
    }

    #[DataProvider('videoFilters')]
    public function test_video_filters_include_accepted_mp4_mime_types(string $filter): void
    {
        $admin = User::factory()->admin()->create();
        $video = Asset::factory()->approved()->create([
            'file_type' => 'video',
            'mime_type' => 'application/mp4',
            'file_path' => 'assets/campaign.mp4',
        ]);
        Asset::factory()->approved()->create();

        $this->actingAs($admin)->get('/assets?type='.$filter)->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$video->id]);
    }

    public static function videoFilters(): array
    {
        return [
            'all videos' => ['video'],
            'MP4 files' => ['mp4'],
        ];
    }

    public function test_client_video_filter_uses_the_published_file_when_a_pdf_replacement_is_pending(): void
    {
        $video = Asset::factory()->approved()->create([
            'file_type' => 'video',
            'mime_type' => 'application/mp4',
            'file_path' => 'assets/campaign.mp4',
        ]);
        AssetVersion::factory()->for($video)->pending()->create([
            'version' => 2,
            'file_type' => 'pdf',
            'mime_type' => 'application/pdf',
        ]);
        $client = User::factory()->clientRep()->create();
        $client->brands()->attach($video->project->brand);

        $this->actingAs($client)->get('/assets?type=video')->assertOk()
            ->assertViewHas('assets', fn ($assets) => $assets->modelKeys() === [$video->id]);
    }
}
