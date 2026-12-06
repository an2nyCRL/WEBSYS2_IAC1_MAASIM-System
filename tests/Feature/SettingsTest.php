<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_every_role_can_open_settings_and_sees_the_account_menu(): void
    {
        $users = [
            User::factory()->admin()->create(),
            User::factory()->accountManager()->create(),
            User::factory()->leadDesigner()->create(),
            User::factory()->clientRep()->create(),
            User::factory()->apiDeveloper()->create(),
            User::factory()->pending()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->get(route('settings.index'))
                ->assertOk()
                ->assertSee('Text size')
                ->assertSee('High contrast')
                ->assertSee('Reduce motion')
                ->assertSee('Session &amp; account', false)
                ->assertSee($user->name);
        }
    }

    public function test_account_menu_lists_profile_settings_and_logout_on_workspace_pages(): void
    {
        $designer = User::factory()->leadDesigner()->create();

        $this->actingAs($designer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('settings.index'), false)
            ->assertSee(route('profile.edit'), false)
            ->assertSee('Account menu')
            ->assertSee('Log out');
    }

    public function test_profile_and_session_account_are_separate_pages_and_the_sidebar_has_no_settings_link(): void
    {
        $user = User::factory()->accountManager()->create();

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Update your name and email address.')
            ->assertDontSee('Change password');

        $this->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Change password')
            ->assertViewHas('canDeleteAccount');

        $this->get(route('dashboard'))->assertOk()->assertDontSee('sidebar-bottom"><a', false);
    }

    public function test_settings_offer_light_dark_and_device_themes(): void
    {
        $user = User::factory()->clientRep()->create();

        $this->actingAs($user)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Theme')
            ->assertSee('value="light"', false)
            ->assertSee('value="dark"', false)
            ->assertSee('Match my device');

        $this->assertStringContainsString('html[data-theme="dark"]', file_get_contents(resource_path('css/app.css')));
    }
}
