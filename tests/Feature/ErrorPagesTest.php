<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_pages_render_the_branded_404(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_forbidden_pages_render_the_branded_403(): void
    {
        $pending = User::factory()->pending()->create();

        $this->actingAs($pending)->get('/reports')->assertForbidden()->assertSee('Access restricted');
    }
}
