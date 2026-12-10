<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Brand;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_without_a_bearer_token(): void
    {
        $this->getJson('/api/assets')->assertUnauthorized();
    }

    public function test_returns_403_for_a_token_owned_by_a_non_developer(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('Wrong role', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets')->assertForbidden();
    }

    public function test_returns_403_when_the_token_lacks_read_ability(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $token = $developer->createToken('Download only', ['assets:download']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets')->assertForbidden();
    }

    public function test_returns_403_for_an_inactive_integration_account(): void
    {
        $developer = User::factory()->apiDeveloper()->inactive()->create();
        $token = $developer->createToken('Disabled integration', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets')->assertForbidden();
    }

    public function test_returns_401_for_a_revoked_token(): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $token = $developer->createToken('Revoked', ['assets:read']);
        $token->accessToken->delete();

        $this->withToken($token->plainTextToken)->getJson('/api/assets')->assertUnauthorized();
    }

    public function test_returns_401_for_an_expired_token(): void
    {
        $this->freezeTime();
        $developer = User::factory()->apiDeveloper()->create();
        $token = $developer->createToken('Expired', ['assets:read'], now()->subMinute());

        $this->withToken($token->plainTextToken)->getJson('/api/assets')->assertUnauthorized();
    }

    public function test_lists_only_permitted_distributable_assets_with_json_pagination_and_no_storage_paths(): void
    {
        $this->freezeTime();
        $brand = Brand::factory()->create();
        $project = Project::factory()->for($brand)->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($brand);
        $allowed = Asset::factory()->for($project)->approved()->hasAttached(Tag::factory())->create(['title' => 'Approved brand artwork']);
        Asset::factory()->for($project)->approved()->expired()->create();
        Asset::factory()->for($project)->pending()->create();
        Asset::factory()->for($project)->approved()->archived()->create();
        Asset::factory()->approved()->create();
        $token = $developer->createToken('Reader', ['assets:read']);

        $response = $this->withToken($token->plainTextToken)->getJson('/api/assets');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $allowed->id)
            ->assertJsonPath('data.0.version.number', 1)
            ->assertJsonStructure([
                'data' => [['id', 'title', 'description', 'client' => ['id', 'name'], 'brand' => ['id', 'name'], 'project' => ['id', 'name'], 'tags', 'version' => ['id', 'number', 'filename', 'file_type', 'mime_type', 'size_bytes', 'approved_at', 'expires_at', 'usage_rights'], 'download_url']],
                'links', 'meta' => ['current_page', 'total'],
            ])
            ->assertJsonMissingPath('data.0.file_path')
            ->assertJsonMissingPath('data.0.version.file_path')
            ->assertJsonMissingPath('data.0.versions');
        $this->assertStringNotContainsString($allowed->currentVersion->file_path, $response->getContent());
    }

    public function test_returns_404_for_an_asset_in_another_brand_of_the_same_client(): void
    {
        $allowedBrand = Brand::factory()->create();
        $otherBrand = Brand::factory()->for($allowedBrand->client)->create();
        $hidden = Asset::factory()->for(Project::factory()->for($otherBrand))->approved()->create();
        $developer = User::factory()->apiDeveloper()->create(['client_id' => $allowedBrand->client_id]);
        $developer->brands()->attach($allowedBrand);
        $token = $developer->createToken('Reader', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets/'.$hidden->id)->assertNotFound();
    }

    public function test_returns_404_for_an_expired_asset_download(): void
    {
        $this->freezeTime();
        $asset = Asset::factory()->approved()->expired()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $token = $developer->createToken('Downloader', ['assets:read', 'assets:download']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets/'.$asset->id.'/download')->assertNotFound();
    }

    public function test_returns_403_for_download_with_a_read_only_token(): void
    {
        $asset = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $token = $developer->createToken('Reader', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets/'.$asset->id.'/download')->assertForbidden();
    }

    public function test_download_streams_the_current_approved_file_while_a_revision_is_pending(): void
    {
        Storage::fake('local');
        $asset = Asset::factory()->approved()->create();
        $current = $asset->currentVersion;
        Storage::disk('local')->put($current->file_path, 'approved-binary-contents');
        AssetVersion::factory()->for($asset)->pending()->create(['version' => 2, 'original_name' => 'unapproved-revision.png']);
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($asset->project->brand);
        $token = $developer->createToken('Downloader', ['assets:read', 'assets:download']);

        $response = $this->withToken($token->plainTextToken)->get('/api/assets/'.$asset->id.'/download');

        $response->assertOk()->assertDownload($current->original_name);
        $this->assertSame('approved-binary-contents', $response->streamedContent());
        Storage::disk('local')->assertExists($current->file_path);
    }

    public function test_brand_filter_cannot_expand_the_integrations_access(): void
    {
        $allowedBrand = Brand::factory()->create();
        $hidden = Asset::factory()->approved()->create();
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($allowedBrand);
        $token = $developer->createToken('Reader', ['assets:read']);

        $this->withToken($token->plainTextToken)
            ->getJson('/api/assets?brand_id='.$hidden->project->brand_id)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_searching_for_zero_returns_only_matching_permitted_assets(): void
    {
        $brand = Brand::factory()->create();
        $project = Project::factory()->for($brand)->create();
        $matching = Asset::factory()->for($project)->approved()->create([
            'title' => 'Campaign 0',
            'description' => 'Launch artwork.',
        ]);
        Asset::factory()->for($project)->approved()->create([
            'title' => 'Editorial cover',
            'description' => 'Print artwork.',
        ]);
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($brand);
        $token = $developer->createToken('Search integration', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets?q=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_search_matches_title_and_description_without_case_sensitivity_inside_the_permitted_brand(): void
    {
        $project = Project::factory()->create();
        $titleMatch = Asset::factory()->for($project)->approved()->create([
            'title' => 'Holiday Banner',
            'description' => 'Campaign cover.',
        ]);
        $descriptionMatch = Asset::factory()->for($project)->approved()->create([
            'title' => 'Product artwork',
            'description' => 'HOLIDAY campaign launch.',
        ]);
        Asset::factory()->for($project)->approved()->create([
            'title' => 'Summer artwork',
            'description' => 'Print cover.',
        ]);
        Asset::factory()->approved()->create(['title' => 'Holiday private artwork']);
        $developer = User::factory()->apiDeveloper()->create();
        $developer->brands()->attach($project->brand);
        $token = $developer->createToken('Search reader', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets?q=hOlIdAy')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['id' => $titleMatch->id, 'title' => 'Holiday Banner'])
            ->assertJsonFragment(['id' => $descriptionMatch->id, 'title' => 'Product artwork'])
            ->assertJsonMissing(['title' => 'Holiday private artwork']);
    }

    #[DataProvider('invalidPageQueries')]
    public function test_invalid_page_filters_return_422(string $query): void
    {
        $developer = User::factory()->apiDeveloper()->create();
        $token = $developer->createToken('Reader', ['assets:read']);

        $this->withToken($token->plainTextToken)->getJson('/api/assets?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public static function invalidPageQueries(): array
    {
        return [
            'zero page' => ['page=0'],
            'non-numeric page' => ['page=invalid'],
            'array page' => ['page[]=1'],
        ];
    }
}
