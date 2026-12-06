<?php

namespace App\Http\Controllers\Api;

use App\Support\MediaStorage;
use App\Http\Controllers\Controller;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->authorizedUser($request, 'assets:read');
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'client_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'project_id' => ['nullable', 'integer', 'min:1'],
            'tag_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'in:image,pdf,video'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->assetsFor($user);

        if (isset($data['q']) && $data['q'] !== '') {
            $query->where(function (Builder $assets) use ($data) {
                $assets->where('title', 'like', '%'.$data['q'].'%')
                    ->orWhere('description', 'like', '%'.$data['q'].'%');
            });
        }

        if (! empty($data['client_id'])) {
            $query->whereHas('project', fn (Builder $projects) => $projects->where('client_id', $data['client_id']));
        }

        if (! empty($data['brand_id'])) {
            $query->whereHas('project', fn (Builder $projects) => $projects->where('brand_id', $data['brand_id']));
        }

        if (! empty($data['project_id'])) {
            $query->where('project_id', $data['project_id']);
        }

        if (! empty($data['tag_id'])) {
            $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($data['tag_id']));
        }

        if (! empty($data['type'])) {
            $query->whereHas('currentVersion', fn (Builder $versions) => $versions->where('file_type', $data['type']));
        }

        return AssetResource::collection(
            $query->orderByDesc('assets.created_at')->orderByDesc('assets.id')
                ->paginate($data['per_page'] ?? 20)->withQueryString()
        );
    }

    public function show(Request $request, Asset $asset): AssetResource
    {
        $user = $this->authorizedUser($request, 'assets:read');

        return new AssetResource($this->assetsFor($user)->whereKey($asset->id)->firstOrFail());
    }

    public function download(Request $request, Asset $asset): StreamedResponse
    {
        $user = $this->authorizedUser($request, 'assets:download');
        $asset = $this->assetsFor($user)->whereKey($asset->id)->firstOrFail();
        Gate::forUser($user)->authorize('download', $asset);
        $version = $asset->currentVersion;

        abort_unless($version && MediaStorage::exists($version->file_path), 404, 'The media file is unavailable.');

        $asset->activities()->create([
            'asset_version_id' => $version->id,
            'user_id' => $user->id,
            'action' => 'download',
            'description' => "Downloaded version {$version->version} through the API.",
        ]);

        return MediaStorage::disk()->download($version->file_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function assetsFor(User $user): Builder
    {
        return Asset::query()->visibleTo($user)->available()
            ->with(['currentVersion', 'project.client', 'project.brand', 'tags']);
    }

    private function authorizedUser(Request $request, string $ability): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401, 'A valid API token is required.');

        $token = $user->currentAccessToken();

        abort_unless(
            $user->is_active && $user->isApiDeveloper()
                && $token instanceof PersonalAccessToken && $request->bearerToken(),
            403,
            'An active API developer account and bearer token are required.'
        );
        abort_unless($token->can($ability), 403, 'This token does not permit the requested action.');

        return $user;
    }
}
