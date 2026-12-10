<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-projects');
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'client_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'create' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        $projects = Project::query()->visibleTo($user)
            ->with(['client', 'brand', 'accountManager', 'designers'])
            ->withCount(['assets' => fn ($query) => $query->whereNull('archived_at')])
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($search) => $search
                ->whereLike('name', '%'.$request->string('q').'%')
                ->orWhereHas('client', fn ($client) => $client->whereLike('name', '%'.$request->string('q').'%'))
                ->orWhereHas('brand', fn ($brand) => $brand->whereLike('name', '%'.$request->string('q').'%'))))
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->when($request->filled('brand_id'), fn ($query) => $query->where('brand_id', $request->integer('brand_id')))
            ->orderByDesc('id')->paginate(12)->withQueryString();
        $clients = $user->can('create', Project::class)
            ? Client::query()
                ->when(! $user->isAdmin(), fn ($query) => $query->where('account_manager_id', $user->id))
                ->orderBy('name')
                ->get()
            : collect();
        $brands = $clients->isNotEmpty()
            ? Brand::query()->whereIn('client_id', $clients->modelKeys())->with('client')->orderBy('name')->get()
            : collect();
        $designers = $user->isAdmin()
            ? User::query()->where('role', Role::LeadDesigner->value)->where('is_active', true)->orderBy('name')->get()
            : collect();
        $accountManagers = $user->isAdmin()
            ? User::query()->where('role', Role::AccountManager->value)->where('is_active', true)->orderBy('name')->get()
            : collect();

        $selectedBrand = $request->filled('brand_id')
            ? Brand::query()->visibleTo($user)->findOrFail($request->integer('brand_id'))
            : null;
        $selectedClient = $request->filled('client_id')
            ? Client::query()->visibleTo($user)->findOrFail($request->integer('client_id'))
            : $selectedBrand?->client;
        abort_if($selectedBrand && $selectedClient && $selectedBrand->client_id !== $selectedClient->id, 404);

        return view('projects.index', compact('projects', 'clients', 'brands', 'designers', 'accountManagers', 'selectedBrand', 'selectedClient'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);
        $data = $request->validate($this->rules($request));
        $client = Client::query()->visibleTo($request->user())->findOrFail($data['client_id']);
        Gate::authorize('update', $client);
        DB::transaction(function () use ($request, $data, $client) {
            $defaultManagerId = ($client->account_manager_id !== null && User::query()
                ->where('role', Role::AccountManager->value)
                ->where('is_active', true)
                ->whereKey($client->account_manager_id)
                ->exists())
                ? $client->account_manager_id
                : null;

            $managerId = $request->user()->isAdmin()
                ? (array_key_exists('account_manager_id', $data) ? $data['account_manager_id'] : $defaultManagerId)
                : $request->user()->id;
            $managerId = $this->lockActiveManager($managerId);
            $lockedClient = Client::query()->lockForUpdate()->findOrFail($client->id);
            Gate::authorize('update', $lockedClient);
            $project = Project::create(collect($data)->only(['client_id', 'brand_id', 'name', 'description'])->all() + [
                'account_manager_id' => $managerId,
            ]);
            $project->designers()->sync($data['designer_ids'] ?? []);
        });

        return redirect()->route('projects.index')->with('success', 'Project created and assignments saved.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $data = $request->validate($this->rules($request, $project));
        DB::transaction(function () use ($request, $project, $data) {
            $changes = collect($data)->only(['name', 'description'])->all();
            if ($request->user()->isAdmin() && array_key_exists('account_manager_id', $data)) {
                $changes['account_manager_id'] = $this->lockActiveManager($data['account_manager_id']);
            }
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            Gate::authorize('update', $locked);
            $locked->update($changes);
            if (array_key_exists('designer_ids', $data)) {
                $locked->designers()->sync($data['designer_ids'] ?? []);
            }
        });

        return redirect()->route('projects.index')->with('success', 'Project details and assignments updated.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        DB::transaction(function () use ($request, $project) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            Gate::authorize('delete', $locked);
            $request->validate([
                'confirm_name' => ['required', 'string', Rule::in([$locked->name])],
            ], [
                'confirm_name.required' => 'Type the project name to confirm deletion.',
                'confirm_name.in' => 'The project name does not match. Nothing was deleted.',
            ]);
            $mediaPaths = $locked->assets()
                ->with('versions')
                ->get()
                ->flatMap(fn (Asset $asset): array => array_merge(
                    [$asset->file_path],
                    $asset->versions->pluck('file_path')->all(),
                ))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $locked->designers()->detach();
            $locked->delete();

            DB::afterCommit(function () use ($mediaPaths): void {
                foreach (array_chunk($mediaPaths, 1000) as $paths) {
                    try {
                        $referencedPaths = AssetVersion::query()->whereIn('file_path', $paths)->pluck('file_path')
                            ->merge(Asset::query()->whereIn('file_path', $paths)->pluck('file_path'))
                            ->all();
                    } catch (Throwable $exception) {
                        report($exception);

                        continue;
                    }

                    foreach (array_diff($paths, $referencedPaths) as $mediaPath) {
                        try {
                            MediaStorage::disk()->delete($mediaPath);
                        } catch (Throwable $exception) {
                            report($exception);
                        }
                    }
                }
            });
        });

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    private function rules(Request $request, ?Project $project = null): array
    {
        return [
            'client_id' => $project ? ['required', 'integer', Rule::in([$project->client_id])] : ['required', 'integer', 'exists:clients,id'],
            'brand_id' => $project ? ['required', 'integer', Rule::in([$project->brand_id])] : ['required', 'integer', Rule::exists('brands', 'id')->where('client_id', $request->integer('client_id'))],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'account_manager_id' => $request->user()->isAdmin()
                ? ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', Role::AccountManager->value)->where('is_active', true)]
                : ['prohibited'],
            'designer_ids' => ['sometimes', 'nullable', 'array', 'max:50'],
            'designer_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', Role::LeadDesigner->value)->where('is_active', true)],
        ];
    }

    private function lockActiveManager(?int $managerId): ?int
    {
        if ($managerId !== null && ! User::query()->where('role', Role::AccountManager->value)->where('is_active', true)->whereKey($managerId)->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['account_manager_id' => 'Choose an active account manager.']);
        }

        return $managerId;
    }
}
