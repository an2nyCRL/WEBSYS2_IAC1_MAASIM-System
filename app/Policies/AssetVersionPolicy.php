<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\User;

class AssetVersionPolicy
{
    public function view(User $user, AssetVersion $version): bool
    {
        if (! $user->is_active || $user->isPending()) {
            return false;
        }

        $asset = $version->asset;

        if (! $asset || ! Asset::query()->visibleTo($user)->whereKey($asset->id)->exists()) {
            return false;
        }

        return $user->isInternal()
            || ($asset->current_version_id === $version->id && $asset->isAvailable());
    }
}
