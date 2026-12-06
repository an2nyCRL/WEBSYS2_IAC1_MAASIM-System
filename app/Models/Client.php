<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Client extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'brand_name', 'contact_email', 'account_manager_id'];

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function designers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::LeadDesigner->value);
    }

    /**
     * Project ownership remains stable when a designer works for multiple clients.
     */
    public function assets(): HasManyThrough
    {
        return $this->hasManyThrough(Asset::class, Project::class);
    }

    /**
     * Client -> Designer (User) -> Asset. Limited to assets made for this same client,
     * so a designer who also works for other clients does not leak across accounts.
     */
    public function designerAssets(): HasManyThrough
    {
        return $this->hasManyThrough(Asset::class, User::class, 'client_id', 'user_id')
            ->where('users.role', Role::LeadDesigner->value)
            ->whereColumn('assets.client_id', 'clients.id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active || $user->isPending()) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->role) {
            Role::Admin => $query,
            Role::AccountManager => $query->where(fn (Builder $clients) => $clients
                ->where('clients.account_manager_id', $user->id)
                ->orWhereHas('projects', fn (Builder $projects) => $projects->where('projects.account_manager_id', $user->id))),
            Role::LeadDesigner => $query->whereHas('projects.designers', fn (Builder $designers) => $designers->whereKey($user->id)),
            Role::ClientRep, Role::ApiDeveloper => $query->whereHas('brands.users', fn (Builder $users) => $users->whereKey($user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
