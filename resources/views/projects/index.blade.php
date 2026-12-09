<x-app-layout>
    <x-page-heading title="Projects" description="See each project's client, brand, reviewing manager, and assigned designers." eyebrow="Assigned work" />

    <div class="management-list">
        @can('create', \App\Models\Project::class)
            @if($clients->isNotEmpty())
                <details class="panel creation-panel" id="new-project" @if($errors->any() && !old('_editing')) open @endif>
                    <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add project</span><span class="form-help">Choose a brand and assign the team</span></summary>
                    <form method="POST" action="{{ route('projects.store') }}" class="panel-body form-stack" x-data="{ client: @js((string) (old('_editing') ? '' : old('client_id', ''))), brand: @js((string) (old('_editing') ? '' : old('brand_id', ''))) }">
                        @csrf
                        <div class="form-row">
                            <div class="form-field">
                                <label for="project-name" class="form-label">Project name</label>
                                <input type="text" id="project-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="180" placeholder="For example: Holiday campaign">
                            </div>
                            <div class="form-field">
                                <label for="project-manager" class="form-label">Project account manager</label>
                                <select id="project-manager" name="account_manager_id">
                                    <option value="">Assign later</option>
                                    @foreach($accountManagers as $accountManager)
                                        <option value="{{ $accountManager->id }}" @selected((old('_editing') ? '' : old('account_manager_id')) == $accountManager->id)>{{ $accountManager->name }}</option>
                                    @endforeach
                                </select>
                                <p class="form-help">This manager reviews submissions. A project without a manager can hold drafts, but cannot receive submissions.</p>
                                @if($accountManagers->isEmpty())
                                    <p class="form-help"><a href="{{ route('users.index') }}" class="text-link">Add an active account manager in People & access.</a></p>
                                @endif
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="client-id" class="form-label">Client account</label>
                                <select id="client-id" name="client_id" required x-model="client" @change="brand = ''">
                                    <option value="">Select a client</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" @selected((old('_editing') ? '' : old('client_id')) == $client->id)>{{ $client->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="brand-id" class="form-label">Brand</label>
                                <select id="brand-id" name="brand_id" required x-model="brand" :disabled="!client">
                                    <option value="">Select a brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" x-show="client === '{{ $brand->client_id }}'" :disabled="client !== '{{ $brand->client_id }}'" @selected((old('_editing') ? '' : old('brand_id')) == $brand->id)>{{ $brand->client?->name }} / {{ $brand->name }}</option>
                                    @endforeach
                                </select>
                                <p class="form-help">Choose a client first. Missing a brand? <a href="{{ route('brands.index') }}" class="text-link">Add it in Brands.</a></p>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="project-description" class="form-label">Description <span class="form-help">(optional)</span></label>
                                <textarea id="project-description" name="description" rows="3" maxlength="2000" placeholder="A short brief for the team">{{ old('_editing') ? '' : old('description') }}</textarea>
                            </div>
                            <fieldset class="form-field">
                                <legend class="form-label mb-2">Assigned designers</legend>
                                <div class="selection-list">
                                    @forelse($designers as $designer)
                                        <label><input type="checkbox" name="designer_ids[]" value="{{ $designer->id }}" @checked(in_array($designer->id, (array) (old('_editing') ? [] : old('designer_ids', []))))><span>{{ $designer->name }}</span></label>
                                    @empty
                                        <p class="form-help">No active designers yet. Add a lead designer in People & access.</p>
                                    @endforelse
                                </div>
                                <p class="form-help">Only assigned designers can upload work to this project.</p>
                            </fieldset>
                        </div>
                        <div><button type="submit" class="btn btn-primary" @disabled($brands->isEmpty())>Create project</button></div>
                    </form>
                </details>
            @else
                <div class="notice notice-neutral">
                    <x-icon name="info" />
                    <p>Add a client and a brand before creating a project. <a href="{{ route('clients.index') }}" class="text-link">Open Clients</a></p>
                </div>
            @endif
        @else
            <div class="notice notice-neutral">
                <x-icon name="info" />
                <p>Your project assignments determine which assets and submissions you can see. An administrator creates projects and updates manager and designer assignments.</p>
            </div>
        @endcan

        <section class="panel">
            <div class="panel-heading">
                <h2>{{ auth()->user()->isAdmin() ? 'All projects' : 'Your projects' }}</h2>
                <span class="form-help">{{ number_format($projects->total()) }} {{ Str::plural('project', $projects->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Project / brand</th><th scope="col">Project account manager</th><th scope="col">Designers</th><th scope="col">Assets</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($projects as $project)
                            <tr>
                                <td>
                                    <a href="{{ route('assets.index', ['project_id' => $project->id]) }}" class="primary-cell">{{ $project->name }}</a>
                                    <div class="secondary-cell">{{ $project->client?->name }} / {{ $project->brand?->name }}</div>
                                    @if($project->description)
                                        <div class="secondary-cell">{{ Str::limit($project->description, 90) }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $project->accountManager?->name ?? 'Unassigned' }}
                                    @if(!$project->accountManager?->is_active)
                                        <div class="secondary-cell">Assign an active manager to enable submissions.</div>
                                    @endif
                                </td>
                                <td>
                                    @forelse($project->designers as $designer)
                                        <div>{{ $designer->name }}</div>
                                    @empty
                                        <span class="secondary-cell">No designers assigned</span>
                                    @endforelse
                                </td>
                                <td>{{ number_format($project->assets_count ?? 0) }}</td>
                                <td>
                                    <div class="record-actions">
                                        <a href="{{ route('assets.index', ['project_id' => $project->id]) }}" class="btn btn-secondary btn-sm">Open library</a>
                                        @can('create', \App\Models\Asset::class)
                                            <a href="{{ route('assets.create', ['project_id' => $project->id]) }}" class="btn btn-primary btn-sm">Upload asset</a>
                                        @endcan
                                        @can('update', $project)
                                            @php($editingRecord = old('_editing') === 'projects-'.$project->id)
                                            <details class="inline-editor" @if($editingRecord) open @endif>
                                                <summary>Edit project</summary>
                                                <form method="POST" action="{{ route('projects.update', $project) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="_editing" value="projects-{{ $project->id }}">
                                                    <input type="hidden" name="client_id" value="{{ $project->client_id }}">
                                                    <input type="hidden" name="brand_id" value="{{ $project->brand_id }}">
                                                    <div class="form-field">
                                                        <label for="project-name-{{ $project->id }}" class="form-label">Project name</label>
                                                        <input type="text" id="project-name-{{ $project->id }}" name="name" value="{{ $editingRecord ? old('name') : $project->name }}" required maxlength="180">
                                                    </div>
                                                    <div class="form-field">
                                                        <label for="project-desc-{{ $project->id }}" class="form-label">Description</label>
                                                        <textarea id="project-desc-{{ $project->id }}" name="description" rows="3" maxlength="2000">{{ $editingRecord ? old('description') : $project->description }}</textarea>
                                                    </div>
                                                    <div class="form-field">
                                                        <label for="project-manager-{{ $project->id }}" class="form-label">Project account manager</label>
                                                        <select id="project-manager-{{ $project->id }}" name="account_manager_id">
                                                            <option value="">Unassigned</option>
                                                            @foreach($accountManagers as $accountManager)
                                                                <option value="{{ $accountManager->id }}" @selected(($editingRecord ? old('account_manager_id') : $project->account_manager_id) == $accountManager->id)>{{ $accountManager->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <p class="form-help">Changing this assignment updates project and review access immediately.</p>
                                                    </div>
                                                    <fieldset class="form-field">
                                                        <legend class="form-label mb-2">Assigned designers</legend>
                                                        <div class="selection-list">
                                                            @forelse($designers as $designer)
                                                                <label><input type="checkbox" name="designer_ids[]" value="{{ $designer->id }}" @checked($editingRecord ? in_array($designer->id, (array) old('designer_ids', [])) : $project->designers->contains('id', $designer->id))><span>{{ $designer->name }}</span></label>
                                                            @empty
                                                                <p class="form-help">No active designers available.</p>
                                                            @endforelse
                                                        </div>
                                                    </fieldset>
                                                    <p class="form-help">Client and brand stay fixed so existing assets keep their access permissions.</p>
                                                    <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                                </form>
                                                 @can('delete', $project)
                                                <form method="POST" action="{{ route('projects.destroy', $project) }}" style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e7e5e4;" onsubmit="return confirm('Delete ' + {{ \Illuminate\Support\Js::from($project->name) }} + '? This will permanently remove the project and its assets.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm" style="width: 100%; justify-content: center; background-color: #dc2626; color: #ffffff; border-color: #dc2626;">Delete project</button>
                                                </form>
                                            @endcan
                                            </details>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="table-empty">{{ auth()->user()->isAdmin() ? 'No projects yet. Add a project and assign its team to get started.' : 'No projects assigned yet. Ask an administrator to assign a project to your account.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="pagination-wrap">{{ $projects->links() }}</div>
</x-app-layout>
