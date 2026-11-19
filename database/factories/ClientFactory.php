<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_manager_id' => User::factory()->accountManager(),
            'name' => fake()->unique()->company(),
            'brand_name' => fake()->unique()->lastName().' '.fake()->randomElement(['Foods', 'Mobile', 'Bank', 'Retail', 'Air', 'Telecom']),
            'contact_email' => fake()->companyEmail(),
        ];
    }
}
