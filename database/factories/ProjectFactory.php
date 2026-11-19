<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'client_id' => fn (array $attributes): int => Brand::findOrFail($attributes['brand_id'])->client_id,
            'account_manager_id' => fn (array $attributes): ?int => Client::findOrFail($attributes['client_id'])->account_manager_id,
            'name' => fake()->randomElement(['Summer', 'Holiday', 'Rebrand', 'Product Launch', 'Anniversary', 'Back to School'])
                .' '.fake()->randomElement(['Campaign', 'Push', 'Refresh', 'Series'])
                .' '.fake()->year(),
            'description' => fake()->sentence(),
        ];
    }
}
