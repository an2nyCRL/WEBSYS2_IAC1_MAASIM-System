<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\AssetActivity> */
class AssetActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory()->withoutVersion(),
            'asset_version_id' => null,
            'user_id' => User::factory()->leadDesigner(),
            'action' => 'uploaded',
            'description' => 'Uploaded the first version.',
        ];
    }
}
