<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'client_id' => fn (array $attributes): int => Project::findOrFail($attributes['project_id'])->client_id,
            'user_id' => User::factory()->leadDesigner(),
            'title' => Str::title(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'file_path' => 'assets/factory/'.Str::uuid().'.png',
            'file_type' => 'image',
            'mime_type' => 'image/png',
            'file_size' => 15000,
            'status' => AssetStatus::Draft,
            'version' => 1,
            'archived_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Asset $asset): void {
            $asset->project->designers()->syncWithoutDetaching([$asset->user_id]);

            $version = AssetVersion::factory()->for($asset)->create([
                'version' => 1,
                'uploaded_by' => $asset->user_id,
                'original_name' => Str::slug($asset->title).'.'.pathinfo($asset->file_path, PATHINFO_EXTENSION),
                'file_path' => $asset->file_path,
                'file_type' => $asset->file_type,
                'mime_type' => $asset->mime_type,
                'file_size' => $asset->file_size,
                'status' => $asset->status,
                'approved_by' => $asset->approved_by,
                'approved_at' => $asset->approved_at,
                'expires_at' => $asset->expires_at,
            ]);

            if ($version->status === AssetStatus::Approved) {
                $asset->update(['current_version_id' => $version->id]);
            }
        });
    }

    public function withoutVersion(): static
    {
        return $this->newInstance(['afterCreating' => new Collection]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Draft]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Rejected]);
    }

    public function approved(?User $by = null): static
    {
        return $this->state(fn (): array => [
            'status' => AssetStatus::Approved,
            'approved_by' => $by?->id ?? User::factory()->accountManager(),
            'approved_at' => now()->subDay(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subDay()]);
    }

    public function expiresLater(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->addMonths(6)]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['archived_at' => now()]);
    }
}
