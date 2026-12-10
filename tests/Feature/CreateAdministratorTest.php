<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdministratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_interactive_command_creates_the_first_administrator_with_a_hashed_password(): void
    {
        $this->artisan('maasim:create-admin')
            ->expectsQuestion('Administrator name', 'Agency Owner')
            ->expectsQuestion('Administrator email', 'OWNER@example.test')
            ->expectsQuestion('Administrator password', 'OwnerPassword!2026')
            ->expectsQuestion('Confirm password', 'OwnerPassword!2026')
            ->expectsOutput('Administrator created: owner@example.test')
            ->assertExitCode(0);

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame(Role::Admin, $owner->role);
        $this->assertTrue($owner->is_active);
        $this->assertTrue(Hash::check('OwnerPassword!2026', $owner->password));
        $this->assertNotSame('OwnerPassword!2026', $owner->password);
    }

    public function test_the_bootstrap_command_refuses_when_an_active_administrator_exists(): void
    {
        User::factory()->admin()->create();

        $this->artisan('maasim:create-admin')
            ->expectsOutput('An active administrator already exists. Use People & access to add additional administrators.')
            ->assertExitCode(1);

        $this->assertSame(1, User::count());
    }

    public function test_the_bootstrap_command_rejects_a_weak_password_without_creating_an_account(): void
    {
        $this->artisan('maasim:create-admin')
            ->expectsQuestion('Administrator name', 'Agency Owner')
            ->expectsQuestion('Administrator email', 'owner@example.test')
            ->expectsQuestion('Administrator password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_the_bootstrap_command_refuses_noninteractive_execution(): void
    {
        $this->artisan('maasim:create-admin', ['--no-interaction' => true])
            ->expectsOutput('Run this command interactively so the administrator password can be entered privately.')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_the_bootstrap_command_rejects_a_password_that_bcrypt_cannot_hash(): void
    {
        $password = "Invalid\0Password!2026";

        $this->artisan('maasim:create-admin')
            ->expectsQuestion('Administrator name', 'Agency Owner')
            ->expectsQuestion('Administrator email', 'owner@example.test')
            ->expectsQuestion('Administrator password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }
}
