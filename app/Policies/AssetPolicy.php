<?php

namespace App\Policies;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->isPending();
    }

    public function view(User $user, Asset $asset): bool
    {
        return $this->viewAny($user)
            && Asset::query()->visibleTo($user)->whereKey($asset->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isLeadDesigner();
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->is_active
            && $user->isLeadDesigner()
            && $asset->user_id === $user->id
            && $asset->archived_at === null
            && $this->view($user, $asset);
    }

    public function uploadVersion(User $user, Asset $asset): bool
    {
        return $this->update($user, $asset)
            && ! in_array($asset->latestVersion?->status, [AssetStatus::Draft, AssetStatus::Pending], true);
    }

    public function submit(User $user, Asset $asset): bool
    {
        return $this->update($user, $asset)
            && $asset->latestVersion?->status === AssetStatus::Draft;
    }

    public function review(User $user, Asset $asset): bool
    {
        return $user->is_active
            && $user->isAccountManager()
            && $asset->archived_at === null
            && $asset->latestVersion?->status === AssetStatus::Pending
            && $asset->latestVersion?->uploaded_by !== $user->id
            && $this->view($user, $asset);
    }

    public function download(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset) && $asset->isAvailable();
    }

    public function archive(User $user, Asset $asset): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isAccountManager())
            && $asset->archived_at === null
            && $this->view($user, $asset);
    }

    public function restore(User $user, Asset $asset): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isAccountManager())
            && $asset->archived_at !== null
            && $this->view($user, $asset);
    }
}
