<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = ['client_id', 'brand_id', 'account_manager_id', 'name', 'description'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function designers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')->withTimestamps();
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active || $user->isPending()) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->role) {
            Role::Admin => $query,
            Role::AccountManager => $query->where(fn (Builder $projects) => $projects
                ->where('projects.account_manager_id', $user->id)
                ->orWhere(fn (Builder $fallback) => $fallback
                    ->whereNull('projects.account_manager_id')
                    ->whereHas('client', fn (Builder $clients) => $clients->where('clients.account_manager_id', $user->id)))),
            Role::LeadDesigner => $query->whereHas('designers', fn (Builder $designers) => $designers->whereKey($user->id)),
            Role::ClientRep, Role::ApiDeveloper => $query->whereHas('brand.users', fn (Builder $users) => $users->whereKey($user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}