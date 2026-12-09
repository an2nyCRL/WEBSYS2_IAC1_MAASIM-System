<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InclusiveUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_have_a_language_and_a_skip_link(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<html lang="en"', false)
                ->assertSee('Skip to account form')
                ->assertSee('id="account-form"', false);
        }
    }

    public function test_signed_in_pages_have_a_language_skip_link_and_main_landmark(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/assets')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Skip to content')
            ->assertSee('id="main-content"', false);
    }

    public function test_login_fields_have_labels_and_autocomplete_hints(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false)
            ->assertSee('autocomplete="current-password"', false);
    }

    public function test_alt_text_is_saved_on_upload_and_used_in_the_preview(): void
    {
        Storage::fake('local');
        $designer = User::factory()->leadDesigner()->create();
        $project = Project::factory()->create();
        $project->designers()->attach($designer);
        $tag = Tag::factory()->create();

        $this->actingAs($designer)->post('/assets', [
            'project_id' => $project->id,
            'title' => 'Summer banner',
            'alt_text' => 'Orange sun over a calm blue sea',
            'tags' => [$tag->id],
            'file' => UploadedFile::fake()->image('banner.png', 100, 100),
            'usage_rights' => 'Web use for this campaign.',
        ])->assertSessionHasNoErrors();

        $asset = Asset::firstOrFail();
        $this->assertSame('Orange sun over a calm blue sea', $asset->alt_text);

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('alt="Orange sun over a calm blue sea"', false);
    }

    public function test_preview_alt_falls_back_to_the_title_and_edit_form_offers_the_field(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $asset = Asset::factory()->for($designer, 'designer')->create([
            'title' => 'Plain title',
            'alt_text' => null,
        ]);

        $this->actingAs($designer)->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('alt="Preview of Plain title"', false);

        $this->get(route('assets.edit', $asset))
            ->assertOk()
            ->assertSee('Alt text for screen readers')
            ->assertSee('id="alt-text"', false);
    }

    public function test_validation_rejects_overlong_alt_text(): void
    {
        $designer = User::factory()->leadDesigner()->create();
        $asset = Asset::factory()->for($designer, 'designer')->create();

        $this->actingAs($designer)->patch(route('assets.update', $asset), [
            'title' => 'Title',
            'alt_text' => str_repeat('a', 301),
        ])->assertSessionHasErrors('alt_text');
    }

    public function test_asset_cards_use_the_alt_text_and_a_helpful_unavailable_message(): void
    {
        $admin = User::factory()->admin()->create();
        Asset::factory()->create(['title' => 'Card asset', 'alt_text' => 'A red kite in a grey sky']);

        $this->actingAs($admin)->get('/assets')
            ->assertOk()
            ->assertSee('alt="A red kite in a grey sky"', false)
            ->assertSee('Image could not be loaded');
    }

    public function test_stylesheet_supports_high_contrast_and_forced_colors(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('prefers-contrast: more', $css);
        $this->assertStringContainsString('forced-colors: active', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }
}
