<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Project;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AssetWorkflow
{
    /**
     * @param  array{project_id:int|string,title:string,description?:?string,usage_rights?:?string,expires_at?:?string,notes?:?string,submit_for_review?:bool,tags?:array<int,int|string>,tag_ids?:array<int,int|string>}  $data
     */
    public function create(User $user, array $data, UploadedFile $file): Asset
    {
        Gate::forUser($user)->authorize('create', Asset::class);

        $project = Project::query()->visibleTo($user)->with(['brand', 'accountManager'])->findOrFail($data['project_id']);

        $this->ensureProjectBrand($project);

        if (! empty($data['submit_for_review'])) {
            $this->ensureReviewer($project);
        }

        $metadata = $this->storeFile($file);

        try {
            return DB::transaction(function () use ($user, $project, $data, $metadata): Asset {
                DB::afterRollBack(function () use ($metadata): void {
                    MediaStorage::disk()->delete($metadata['file_path']);
                });

                $user = User::query()->lockForUpdate()->findOrFail($user->id);
                Gate::forUser($user)->authorize('create', Asset::class);
                $project = Project::query()->visibleTo($user)->with(['brand', 'accountManager'])
                    ->lockForUpdate()->findOrFail($project->id);
                $this->ensureProjectBrand($project);
                $status = ! empty($data['submit_for_review']) ? AssetStatus::Pending : AssetStatus::Draft;
                if ($status === AssetStatus::Pending) {
                    $this->ensureReviewer($project);
                }
                $expiresAt = $this->expiration($data['expires_at'] ?? null);

                $asset = Asset::create([
                    'client_id' => $project->client_id,
                    'project_id' => $project->id,
                    'user_id' => $user->id,
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'alt_text' => $data['alt_text'] ?? null,
                    'file_path' => $metadata['file_path'],
                    'file_type' => $metadata['file_type'],
                    'mime_type' => $metadata['mime_type'],
                    'file_size' => $metadata['file_size'],
                    'status' => $status,
                    'expires_at' => $expiresAt,
                    'version' => 1,
                ]);

                $version = $asset->versions()->create([
                    ...$metadata,
                    'version' => 1,
                    'uploaded_by' => $user->id,
                    'status' => $status,
                    'expires_at' => $expiresAt,
                    'usage_rights' => $data['usage_rights'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                $asset->tags()->sync($data['tag_ids'] ?? $data['tags'] ?? []);
                $this->record($user, $asset, $version, 'uploaded', 'Uploaded version 1.');

                if ($status === AssetStatus::Pending) {
                    $this->record($user, $asset, $version, 'submitted', 'Submitted version 1 for review.');
                }

                return $asset->load(['latestVersion', 'currentVersion', 'tags', 'project.brand', 'designer']);
            });
        } catch (Throwable $exception) {
            MediaStorage::disk()->delete($metadata['file_path']);

            throw $exception;
        }
    }

    /**
     * @param  array{usage_rights?:?string,expires_at?:?string,notes?:?string,submit_for_review?:bool}  $data
     */
    public function uploadVersion(User $user, Asset $asset, array $data, UploadedFile $file): AssetVersion
    {
        Gate::forUser($user)->authorize('update', $asset);
        $this->ensureNoUnfinishedVersion($asset);
        if (! empty($data['submit_for_review'])) {
            $this->ensureReviewer($asset->project()->with('accountManager')->firstOrFail());
        }
        $metadata = $this->storeFile($file);

        try {
            $version = DB::transaction(function () use ($user, $asset, $data, $metadata): AssetVersion {
                DB::afterRollBack(function () use ($metadata): void {
                    MediaStorage::disk()->delete($metadata['file_path']);
                });

                $user = User::query()->lockForUpdate()->findOrFail($user->id);
                $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
                Gate::forUser($user)->authorize('update', $lockedAsset);
                $this->ensureNoUnfinishedVersion($lockedAsset);
                $latest = $lockedAsset->latestVersion;

                $number = ($latest?->version ?? 0) + 1;
                $status = ! empty($data['submit_for_review']) ? AssetStatus::Pending : AssetStatus::Draft;
                if ($status === AssetStatus::Pending) {
                    $this->ensureReviewer($lockedAsset->project()->with('accountManager')->firstOrFail());
                }
                $expiresAt = $this->expiration($data['expires_at'] ?? null);

                $version = $lockedAsset->versions()->create([
                    ...$metadata,
                    'version' => $number,
                    'uploaded_by' => $user->id,
                    'status' => $status,
                    'expires_at' => $expiresAt,
                    'usage_rights' => $data['usage_rights'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                $lockedAsset->update([
                    'file_path' => $version->file_path,
                    'file_type' => $version->file_type,
                    'mime_type' => $version->mime_type,
                    'file_size' => $version->file_size,
                    'status' => $status,
                    'version' => $number,
                    'expires_at' => $expiresAt,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);

                $this->record($user, $lockedAsset, $version, 'uploaded', "Uploaded version {$number}.");

                if ($status === AssetStatus::Pending) {
                    $this->record($user, $lockedAsset, $version, 'submitted', "Submitted version {$number} for review.");
                }

                return $version;
            });

        } catch (Throwable $exception) {
            MediaStorage::disk()->delete($metadata['file_path']);

            throw $exception;
        }

        $asset->refresh();

        return $version;
    }

    public function submit(User $user, AssetVersion $version): void
    {
        DB::transaction(function () use ($user, $version): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($version->asset_id);
            $lockedVersion = $asset->versions()->whereKey($version->id)->lockForUpdate()->firstOrFail();

            Gate::forUser($user)->authorize('update', $asset);
            $this->ensureLatest($asset, $lockedVersion);

            if ($lockedVersion->status !== AssetStatus::Draft) {
                throw ValidationException::withMessages(['version' => 'Only the latest draft can be submitted for review.']);
            }

            $this->ensureReviewer($asset->project()->with('accountManager')->firstOrFail());

            if ($lockedVersion->isExpired()) {
                throw ValidationException::withMessages(['expires_at' => 'The usage rights have already expired. Upload a revision with valid rights.']);
            }

            $lockedVersion->update(['status' => AssetStatus::Pending]);
            $asset->update(['status' => AssetStatus::Pending]);
            $this->record($user, $asset, $lockedVersion, 'submitted', "Submitted version {$lockedVersion->version} for review.");
        });

        $version->refresh();
    }

    /**
     * @param  array{usage_rights?:?string,expires_at?:?string}  $data
     */
    public function updateDraft(User $user, AssetVersion $version, array $data, ?UploadedFile $file = null): void
    {
        Gate::forUser($user)->authorize('update', $version->asset);

        if ($version->status !== AssetStatus::Draft) {
            throw ValidationException::withMessages(['draft_version_id' => 'Only an unsubmitted draft can be edited.']);
        }

        $validated = Validator::make([
            'usage_rights' => $data['usage_rights'] ?? $version->usage_rights,
            'expires_at' => array_key_exists('expires_at', $data) ? $data['expires_at'] : $version->expires_at?->toDateString(),
        ], [
            'usage_rights' => ['required', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ])->validate();

        $expiresAt = $this->expiration($validated['expires_at']);
        $metadata = $file ? $this->storeFile($file) : null;

        try {
            DB::transaction(function () use ($user, $version, $validated, $expiresAt, $metadata): void {
                if ($metadata) {
                    DB::afterRollBack(function () use ($metadata): void {
                        MediaStorage::disk()->delete($metadata['file_path']);
                    });
                }

                $asset = Asset::query()->lockForUpdate()->findOrFail($version->asset_id);
                $lockedVersion = $asset->versions()->whereKey($version->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($user)->authorize('update', $asset);
                $this->ensureLatest($asset, $lockedVersion);

                if ($lockedVersion->status !== AssetStatus::Draft || $asset->current_version_id === $lockedVersion->id) {
                    throw ValidationException::withMessages(['draft_version_id' => 'Only the latest unsubmitted draft can be edited.']);
                }

                $oldPath = $lockedVersion->file_path;
                $lockedVersion->update([
                    ...($metadata ?? []),
                    'usage_rights' => $validated['usage_rights'],
                    'expires_at' => $expiresAt,
                ]);

                $asset->update([
                    'expires_at' => $expiresAt,
                    'file_path' => $lockedVersion->file_path,
                    'file_type' => $lockedVersion->file_type,
                    'mime_type' => $lockedVersion->mime_type,
                    'file_size' => $lockedVersion->file_size,
                ]);
                $this->record($user, $asset, $lockedVersion, 'draft_updated', 'Updated draft before review.');

                if ($metadata && $oldPath !== $metadata['file_path']) {
                    DB::afterCommit(function () use ($oldPath): void {
                        try {
                            if (! AssetVersion::query()->where('file_path', $oldPath)->exists()
                                && ! Asset::query()->where('file_path', $oldPath)->exists()) {
                                MediaStorage::disk()->delete($oldPath);
                            }
                        } catch (Throwable $exception) {
                            report($exception);
                        }
                    });
                }
            });
        } catch (Throwable $exception) {
            if ($metadata) {
                MediaStorage::disk()->delete($metadata['file_path']);
            }

            throw $exception;
        }

        $version->refresh();
    }

    public function approve(User $user, AssetVersion $version): void
    {
        DB::transaction(function () use ($user, $version): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($version->asset_id);
            $lockedVersion = $asset->versions()->whereKey($version->id)->lockForUpdate()->firstOrFail();

            Gate::forUser($user)->authorize('review', $asset);
            $this->ensureLatest($asset, $lockedVersion);

            if ($lockedVersion->status !== AssetStatus::Pending) {
                throw ValidationException::withMessages(['version' => 'Only a pending version can be approved.']);
            }

            if ($lockedVersion->uploaded_by === $user->id) {
                throw ValidationException::withMessages(['version' => 'A reviewer cannot approve their own upload.']);
            }

            if ($lockedVersion->isExpired()) {
                throw ValidationException::withMessages(['expires_at' => 'Expired usage rights cannot be approved for distribution.']);
            }

            if (! MediaStorage::exists($lockedVersion->file_path)) {
                throw ValidationException::withMessages(['file' => 'The stored file is missing. Request a replacement before approving.']);
            }

            $approvedAt = now();
            $lockedVersion->update([
                'status' => AssetStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => $approvedAt,
                'rejection_reason' => null,
            ]);

            $asset->update([
                'current_version_id' => $lockedVersion->id,
                'status' => AssetStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => $approvedAt,
            ]);

            $this->record($user, $asset, $lockedVersion, 'approved', "Approved version {$lockedVersion->version} for distribution.");
        });

        $version->refresh();
    }

    public function reject(User $user, AssetVersion $version, string $reason): void
    {
        $reason = trim($reason);
        Validator::make(['rejection_reason' => $reason], ['rejection_reason' => ['required', 'string', 'max:2000']])->validate();

        DB::transaction(function () use ($user, $version, $reason): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($version->asset_id);
            $lockedVersion = $asset->versions()->whereKey($version->id)->lockForUpdate()->firstOrFail();

            Gate::forUser($user)->authorize('review', $asset);
            $this->ensureLatest($asset, $lockedVersion);

            if ($lockedVersion->status !== AssetStatus::Pending) {
                throw ValidationException::withMessages(['version' => 'Only a pending version can be returned for changes.']);
            }

            $lockedVersion->update(['status' => AssetStatus::Rejected, 'rejection_reason' => $reason]);
            $asset->update(['status' => AssetStatus::Rejected]);
            $this->record($user, $asset, $lockedVersion, 'rejected', "Requested changes to version {$lockedVersion->version}: {$reason}");
        });

        $version->refresh();
    }

    public function archive(User $user, Asset $asset): void
    {
        DB::transaction(function () use ($user, $asset): void {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            Gate::forUser($user)->authorize('archive', $lockedAsset);
            $lockedAsset->update(['archived_at' => now()]);
            $this->record($user, $lockedAsset, null, 'archived', 'Archived the asset and stopped distribution.');
        });

        $asset->refresh();
    }

    public function restore(User $user, Asset $asset): void
    {
        DB::transaction(function () use ($user, $asset): void {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            Gate::forUser($user)->authorize('restore', $lockedAsset);
            $lockedAsset->update(['archived_at' => null]);
            $this->record($user, $lockedAsset, null, 'restored', 'Restored the asset. Approval and usage rights still apply.');
        });

        $asset->refresh();
    }

    private function ensureProjectBrand(Project $project): void
    {
        if (! $project->brand || $project->brand->client_id !== $project->client_id) {
            throw ValidationException::withMessages(['project_id' => 'Choose a project with a valid brand and client.']);
        }
    }

    private function ensureReviewer(Project $project): void
    {
        $manager = $project->accountManager;
        if (! $manager || ! $manager->is_active || ! $manager->isAccountManager()) {
            throw ValidationException::withMessages([
                'review' => "{$project->name} has no active account manager assigned. Save the asset as a draft or ask an administrator to assign a reviewer to this project before submitting it.",
            ]);
        }
    }

    /**
     * @return array{original_name:string,file_path:string,file_type:string,mime_type:string,file_size:int}
     */
    private function storeFile(UploadedFile $file): array
    {
        Validator::make(['file' => $file], [
            'file' => [
                'required', 'file',
                'mimes:jpg,jpeg,png,webp,gif,pdf,mp4,mov',
                'extensions:jpg,jpeg,png,webp,gif,pdf,mp4,mov',
                'max:51200',
            ],
        ])->validate();

        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $allowedTypes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'gif' => ['image/gif'],
            'pdf' => ['application/pdf'],
            'mp4' => ['video/mp4', 'application/mp4'],
            'mov' => ['video/quicktime'],
        ];

        if (! in_array($mime, $allowedTypes[$extension] ?? [], true)) {
            throw ValidationException::withMessages([
                'file' => 'The file contents do not match its filename extension. Use the original file format.',
            ]);
        }

        $path = $file->store('assets', MediaStorage::diskName());

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The media file could not be stored.');
        }

        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'asset';

        return [
            'original_name' => Str::limit($name, 180, ''),
            'file_path' => $path,
            'file_type' => match ($extension) {
                'pdf' => 'pdf',
                'mp4', 'mov' => 'video',
                default => 'image',
            },
            'mime_type' => $mime,
            'file_size' => (int) $file->getSize(),
        ];
    }

    private function expiration(?string $date): ?Carbon
    {
        Validator::make(['expires_at' => $date], [
            'expires_at' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();

        return $date ? Carbon::parse($date, config('app.timezone'))->endOfDay() : null;
    }

    private function ensureLatest(Asset $asset, AssetVersion $version): void
    {
        if ($asset->latestVersion?->id !== $version->id) {
            throw ValidationException::withMessages(['version' => 'This version has been replaced by a newer revision.']);
        }
    }

    private function ensureNoUnfinishedVersion(Asset $asset): void
    {
        if (in_array($asset->latestVersion?->status, [AssetStatus::Draft, AssetStatus::Pending], true)) {
            throw ValidationException::withMessages(['file' => 'Finish the current draft or review before uploading another version.']);
        }
    }

    private function record(User $user, Asset $asset, ?AssetVersion $version, string $action, string $description): void
    {
        $asset->activities()->create([
            'asset_version_id' => $version?->id,
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
