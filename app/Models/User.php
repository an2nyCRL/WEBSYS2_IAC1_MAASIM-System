<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'client_id', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'pending', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class)->withTimestamps();
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    public function managedClients(): HasMany
    {
        return $this->hasMany(Client::class, 'account_manager_id');
    }

    public function managedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'account_manager_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function uploadedVersions(): HasMany
    {
        return $this->hasMany(AssetVersion::class, 'uploaded_by');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isAccountManager(): bool
    {
        return $this->role === Role::AccountManager;
    }

    public function isLeadDesigner(): bool
    {
        return $this->role === Role::LeadDesigner;
    }

    public function isClientRep(): bool
    {
        return $this->role === Role::ClientRep;
    }

    public function isApiDeveloper(): bool
    {
        return $this->role === Role::ApiDeveloper;
    }

    public function isPending(): bool
    {
        return $this->role === Role::Pending;
    }

    public function isInternal(): bool
    {
        return $this->hasRole(Role::Admin, Role::AccountManager, Role::LeadDesigner);
    }
}
