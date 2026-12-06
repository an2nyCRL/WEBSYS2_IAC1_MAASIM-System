<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_pages_use_a_page_specific_title(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('<title>Overview · MAASIM</title>', false);
    }

    public function test_login_and_register_pages_have_their_own_titles(): void
    {
        $this->get('/login')->assertOk()->assertSee('· Sign in</title>', false);
        $this->get('/register')->assertOk()->assertSee('· Create account</title>', false);
    }
}
