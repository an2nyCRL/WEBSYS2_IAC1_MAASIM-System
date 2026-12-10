<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UploadVersionRequest;
use App\Models\Asset;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\Tag;
use App\Services\AssetWorkflow;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Asset::class);
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'client_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => [Rule::excludeIf($user->isClientRep()), 'nullable', 'integer', 'min:1'],
            'project_id' => ['nullable', 'integer', 'min:1'],
            'tag_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'title', 'title_desc'])],
            'status' => [Rule::excludeIf($user->isClientRep()), 'nullable', Rule::in(['draft', 'pending', 'approved', 'available', 'rejected', 'expired', 'archived'])],
            'type' => ['nullable', Rule::in(['image', 'video', 'document', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'pdf', 'mp4', 'mov'])],
        ]);
        $query = Asset::query()->visibleTo($user)->with(['client', 'project.brand', 'designer', 'tags', 'currentVersion', 'latestVersion']);
        if (($filters['status'] ?? '') === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }
        $search = $filters['q'] ?? null;
        if ($search !== null && $search !== '') {
            $query->where(fn ($q) => $q->whereLike('title', '%'.$search.'%')->orWhereLike('description', '%'.$search.'%'));
        }
        foreach (['client_id', 'project_id'] as $field) {
            if ($filters[$field] ?? null) {
                $query->where($field, $filters[$field]);
            }
        }
        if ($filters['brand_id'] ?? null) {
            $query->whereHas('project', fn ($q) => $q->where('brand_id', $filters['brand_id']));
        }
        if ($filters['tag_id'] ?? null) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $filters['tag_id']));
        }
        $versionRelation = $user->isInternal() && ($filters['status'] ?? null) !== 'available' ? 'latestVersion' : 'currentVersion';
        $status = $filters['status'] ?? null;
        if ($status === 'available') {
            $query->available();
        } elseif ($status === 'expired') {
            $query->whereHas('currentVersion', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()));
        } elseif (in_array($status, ['draft', 'pending', 'approved', 'rejected'], true)) {
            $query->whereHas($versionRelation, fn ($q) => $q->where('status', $status));
        }
        if ($type = $filters['type'] ?? null) {
            $query->whereHas($versionRelation, function ($q) use ($type) {
                match ($type) {
                    'image' => $q->where('mime_type', 'like', 'image/%'),
                    'video' => $q->where('file_type', 'video'),
                    'document' => $q->where('mime_type', 'application/pdf'),
                    'mp4' => $q->whereIn('mime_type', ['video/mp4', 'application/mp4']),
                    default => $q->where('mime_type', match ($type) {
                        'jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
                        'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf',
                        'mov' => 'video/quicktime',
                    }),
                };
            });
        }
        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('updated_at')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            'title_desc' => $query->orderByDesc('title')->orderByDesc('id'),
            default => $query->orderByDesc('updated_at')->orderByDesc('id'),
        };
        $assets = $query->paginate(12)->appends($filters);
        $clients = Client::query()->visibleTo($user)->orderBy('name')->get();
        $brands = Brand::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->visibleTo($user)
            ->when($user->isClientRep(), fn ($query) => $query->whereHas('assets', fn ($assetsQuery) => $assetsQuery->available()))
            ->orderBy('name')->get();
        $tags = Tag::query()
            ->when($user->isClientRep(), fn ($query) => $query->whereHas('assets', fn ($assetsQuery) => $assetsQuery->visibleTo($user)))
            ->orderBy('name')->get();

        return view('assets.index', compact('assets', 'clients', 'brands', 'projects', 'tags'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Asset::class);
        $request->validate(['project_id' => ['nullable', 'integer', 'min:1']]);
        $projects = Project::query()->visibleTo($request->user())->with(['client', 'brand', 'accountManager'])->orderBy('name')->get();
        $tags = Tag::query()->orderBy('name')->get();

        if ($request->filled('project_id')) {
            abort_unless($projects->contains('id', $request->integer('project_id')), 404);
        }

        return view('assets.create', compact('projects', 'tags'));
    }

    public function store(StoreAssetRequest $request, AssetWorkflow $workflow): RedirectResponse
    {
        $asset = $workflow->create($request->user(), $request->validated(), $request->file('file'));

        return redirect()->route('assets.show', $asset)->with('success', $request->boolean('submit_for_review') ? 'Asset uploaded and submitted for review.' : 'Asset saved as a draft.');
    }

    public function show(Request $request, Asset $asset): View
    {
        Gate::authorize('view', $asset);
        $asset->load(['client', 'project.brand', 'project.accountManager', 'designer', 'tags', 'currentVersion.uploader', 'currentVersion.approver']);
        if ($request->user()->isInternal()) {
            $asset->load(['latestVersion', 'versions' => fn ($q) => $q->with(['uploader', 'approver'])->orderByDesc('version'), 'activities' => fn ($q) => $q->with('user')->latest('id')->limit(30)]);
        } else {
            $asset->setRelation('versions', collect([$asset->currentVersion])->filter());
            $asset->setRelation('activities', collect());
        }

        return view('assets.show', compact('asset'));
    }

    public function edit(Request $request, Asset $asset): View
    {
        Gate::authorize('update', $asset);
        $asset->load(['tags', 'project.brand', 'client', 'latestVersion']);
        $projects = Project::query()->whereKey($asset->project_id)->with(['client', 'brand', 'accountManager'])->get();
        $tags = Tag::query()->orderBy('name')->get();

        return view('assets.edit', compact('asset', 'projects', 'tags'));
    }

    public function update(Request $request, Asset $asset, AssetWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('update', $asset);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'alt_text' => ['nullable', 'string', 'max:300'],
            'project_id' => ['sometimes', 'integer', Rule::in([$asset->project_id])],
            'tags' => ['sometimes', 'array', 'max:12'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
            'draft_version_id' => ['sometimes', 'required', 'integer'],
            'submit_for_review' => ['sometimes', 'boolean', Rule::prohibitedIf(! $request->filled('draft_version_id'))],
            'usage_rights' => ['required_with:draft_version_id', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'file' => ['nullable', ...array_slice(UploadVersionRequest::uploadRules()['file'], 1)],
        ]);
        if ($request->hasAny(['usage_rights', 'expires_at']) || $request->hasFile('file')) {
            abort_unless($request->filled('draft_version_id'), 422, 'Select the current draft to change file or usage rights.');
        }
        DB::transaction(function () use ($request, $asset, $data, $workflow) {
            if (isset($data['draft_version_id'])) {
                $draft = $asset->versions()->findOrFail($data['draft_version_id']);
                $workflow->updateDraft($request->user(), $draft, $data, $request->file('file'));
                if ($request->boolean('submit_for_review')) {
                    $workflow->submit($request->user(), $draft);
                }
            }
            $asset->update(['title' => $data['title'], 'description' => $data['description'] ?? null, 'alt_text' => $data['alt_text'] ?? null]);
            $asset->tags()->sync($data['tags'] ?? []);
            $asset->activities()->create(['user_id' => $request->user()->id, 'action' => 'metadata_updated', 'description' => 'Updated the asset title, description, or tags.']);
        });

        return redirect()->route('assets.show', $asset)->with('success', $request->boolean('submit_for_review')
            ? 'Draft updated and submitted for review.'
            : 'Asset details updated.');
    }

    public function download(Request $request, Asset $asset): StreamedResponse
    {
        Gate::authorize('download', $asset);
        $version = $asset->currentVersion;
        abort_unless($version && MediaStorage::exists($version->file_path), 404, 'This file is unavailable.');
        $asset->activities()->create(['asset_version_id' => $version->id, 'user_id' => $request->user()->id, 'action' => 'download', 'description' => 'Downloaded the current approved version.']);

        return MediaStorage::disk()->download($version->file_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function archive(Request $request, Asset $asset, AssetWorkflow $workflow): RedirectResponse
    {
        $workflow->archive($request->user(), $asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Asset archived. Client and API distribution is blocked.');
    }

    public function restore(Request $request, Asset $asset, AssetWorkflow $workflow): RedirectResponse
    {
        $workflow->restore($request->user(), $asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Asset restored. Approval and usage-rights checks still apply.');
    }
}
