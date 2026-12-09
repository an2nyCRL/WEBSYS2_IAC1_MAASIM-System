<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->isPending();
    }

    public function view(User $user, Project $project): bool
    {
        return $this->viewAny($user)
            && Project::query()->visibleTo($user)->whereKey($project->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->is_active && $user->isAdmin()
            && Project::query()->visibleTo($user)->whereKey($project->id)->exists();
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isAccountManager())
            && Project::query()->visibleTo($user)->whereKey($project->id)->exists();
    }
}
