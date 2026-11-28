<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetLibrarySortTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_can_be_sorted_by_title_in_both_directions(): void
    {
        $admin = User::factory()->admin()->create();
        Asset::factory()->create(['title' => 'Alpha sorting asset']);
        Asset::factory()->create(['title' => 'Zulu sorting asset']);

        $this->actingAs($admin)->get('/assets?sort=title')
            ->assertOk()->assertSeeInOrder(['Alpha sorting asset', 'Zulu sorting asset']);

        $this->get('/assets?sort=title_desc')
            ->assertOk()->assertSeeInOrder(['Zulu sorting asset', 'Alpha sorting asset']);
    }

    public function test_unknown_sort_values_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/assets?sort=bogus')->assertSessionHasErrors('sort');
    }
}
