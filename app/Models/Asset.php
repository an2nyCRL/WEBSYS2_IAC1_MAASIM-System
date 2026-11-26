<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'project_id', 'user_id', 'title', 'description',
        'file_path', 'file_type', 'mime_type', 'file_size', 'status',
        'approved_by', 'approved_at', 'expires_at', 'version', 'parent_id',
        'current_version_id', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
            'archived_at' => 'datetime',
            'file_size' => 'integer',
            'version' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'asset_tag');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AssetVersion::class, 'current_version_id');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(AssetVersion::class)->ofMany('version', 'max');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AssetVersion::class)->orderByDesc('version');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AssetActivity::class)->latest('id');
    }

    public function versionFor(User $user): ?AssetVersion
    {
        return $user->isInternal() ? $this->latestVersion : $this->currentVersion;
    }

    public function isExpired(): bool
    {
        return ($this->currentVersion ?? $this->latestVersion)?->isExpired() ?? false;
    }

    public function isApproved(): bool
    {
        return $this->currentVersion?->isApproved() ?? false;
    }

    public function isAvailable(): bool
    {
        return $this->archived_at === null
            && $this->currentVersion !== null
            && $this->currentVersion->asset_id === $this->id
            && $this->currentVersion->isAvailable();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->whereHas('currentVersion', fn (Builder $versions) => $versions->where('status', AssetStatus::Approved->value));
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->whereHas('currentVersion', fn (Builder $versions) => $versions->notExpired());
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('assets.archived_at')
            ->whereHas('currentVersion', fn (Builder $versions) => $versions->available()->whereColumn('asset_versions.asset_id', 'assets.id'));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active || $user->isPending()) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->role) {
            Role::Admin => $query,
            Role::AccountManager => $query->whereHas('project', fn (Builder $projects) => $projects
                ->where('projects.account_manager_id', $user->id)
                ->orWhere(fn (Builder $fallback) => $fallback
                    ->whereNull('projects.account_manager_id')
                    ->whereHas('client', fn (Builder $clients) => $clients->where('clients.account_manager_id', $user->id)))),
            Role::LeadDesigner => $query->whereHas('project.designers', fn (Builder $designers) => $designers->whereKey($user->id)),
            Role::ClientRep, Role::ApiDeveloper => $query->available()->whereHas('project.brand.users', fn (Builder $users) => $users->whereKey($user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}