<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Services\UsageRights;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id', 'version', 'uploaded_by', 'original_name',
        'file_path', 'file_type', 'mime_type', 'file_size', 'status',
        'approved_by', 'approved_at', 'expires_at', 'usage_rights',
        'notes', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
            'version' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isExpiredAt(DateTimeInterface $moment): bool
    {
        return UsageRights::isExpired($this->expires_at, $moment);
    }

    public function isExpired(): bool
    {
        return $this->isExpiredAt(now());
    }

    public function isApproved(): bool
    {
        return $this->status === AssetStatus::Approved;
    }

    public function isAvailable(): bool
    {
        return $this->isApproved() && ! $this->isExpired();
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $versions) {
            $versions->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', AssetStatus::Approved->value)->notExpired();
    }

    public function scopeAwaitingReviewFor(Builder $query, User $user): Builder
    {
        if (! $user->isInternal() || ! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('asset_versions.status', AssetStatus::Pending->value)
            ->whereRaw('asset_versions.version = (select max(review_latest.version) from asset_versions as review_latest where review_latest.asset_id = asset_versions.asset_id)')
            ->whereHas('asset', fn (Builder $assets) => $assets->visibleTo($user)->whereNull('assets.archived_at'));
    }
}
