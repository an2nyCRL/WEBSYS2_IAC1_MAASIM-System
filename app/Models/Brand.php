<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['client_id', 'name', 'description'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active || $user->isPending()) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->role) {
            Role::Admin => $query,
            Role::AccountManager => $query->where(fn (Builder $brands) => $brands
                ->whereHas('client', fn (Builder $clients) => $clients->where('account_manager_id', $user->id))
                ->orWhereHas('projects', fn (Builder $projects) => $projects->where('account_manager_id', $user->id))),
            Role::LeadDesigner => $query->whereHas('projects.designers', fn (Builder $designers) => $designers->whereKey($user->id)),
            Role::ClientRep, Role::ApiDeveloper => $query->whereHas('users', fn (Builder $users) => $users->whereKey($user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
