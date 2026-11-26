<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

class BrandPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->isPending();
    }

    public function view(User $user, Brand $brand): bool
    {
        return $this->viewAny($user)
            && Brand::query()->visibleTo($user)->whereKey($brand->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isAccountManager());
    }

    public function update(User $user, Brand $brand): bool
    {
        return $this->create($user)
            && ($user->isAdmin() || $brand->client->account_manager_id === $user->id);
    }
}
