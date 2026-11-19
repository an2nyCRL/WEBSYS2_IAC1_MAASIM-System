<?php

namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Pending,
            'client_id' => null,
            'is_active' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    public function accountManager(): static
    {
        return $this->state(fn () => ['role' => Role::AccountManager]);
    }

    public function leadDesigner(): static
    {
        return $this->state(fn () => ['role' => Role::LeadDesigner]);
    }

    public function clientRep(): static
    {
        return $this->state(fn () => ['role' => Role::ClientRep]);
    }

    public function apiDeveloper(): static
    {
        return $this->state(fn (): array => ['role' => Role::ApiDeveloper]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['role' => Role::Pending]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
