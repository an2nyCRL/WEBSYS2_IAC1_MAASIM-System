<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AssetVersion> */
class AssetVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory()->withoutVersion(),
            'version' => 1,
            'uploaded_by' => fn (array $attributes): int => Asset::findOrFail($attributes['asset_id'])->user_id,
            'original_name' => 'campaign-artwork.png',
            'file_path' => 'assets/factory/'.Str::uuid().'.png',
            'file_type' => 'image',
            'mime_type' => 'image/png',
            'file_size' => 15000,
            'status' => AssetStatus::Draft,
            'usage_rights' => 'Approved use for web, print, and social campaigns.',
            'notes' => 'Initial design submission.',
            'approved_by' => null,
            'approved_at' => null,
            'expires_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Pending]);
    }

    public function approved(?User $by = null): static
    {
        return $this->state(fn (): array => [
            'status' => AssetStatus::Approved,
            'approved_by' => $by?->id ?? User::factory()->accountManager(),
            'approved_at' => now()->subDay(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => AssetStatus::Rejected,
            'rejection_reason' => 'Please revise the layout before resubmitting.',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subDay()]);
    }
}
