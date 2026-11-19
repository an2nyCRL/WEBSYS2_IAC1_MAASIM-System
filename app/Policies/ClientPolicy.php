<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->isPending();
    }

    public function view(User $user, Client $client): bool
    {
        return $this->viewAny($user)
            && Client::query()->visibleTo($user)->whereKey($client->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Client $client): bool
    {
        return $user->is_active
            && ($user->isAdmin() || ($user->isAccountManager() && $client->account_manager_id === $user->id));
    }
}
