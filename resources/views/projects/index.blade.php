<x-app-layout>
    <x-page-heading title="Projects" description="Open a project to find its files. Administrators can create projects and assign the team." eyebrow="Assigned work">
        @can('create', \App\Models\Project::class)
            @if($clients->isNotEmpty())
                <a href="#new-project" data-open-panel="new-project" class="btn btn-primary"><x-icon name="plus" />Add project</a>
            @endif
        @endcan
    </x-page-heading>

    <form method="GET" action="{{ route('projects.index') }}" class="library-toolbar management-toolbar" role="search">
        <div class="filter-line">
            <div class="filter-select flex-1">
                <label for="projects-search">Find projects</label>
                <input id="projects-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search project, client, or brand">
            </div>
            @if(request()->filled('client_id'))<input type="hidden" name="client_id" value="{{ request('client_id') }}">@endif
            @if(request()->filled('brand_id'))<input type="hidden" name="brand_id" value="{{ request('brand_id') }}">@endif
            <div class="flex gap-2 self-end">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if(request()->filled('q') || request()->filled('client_id') || request()->filled('brand_id'))
                    <a href="{{ route('projects.index') }}" class="btn btn-quiet">Clear</a>
                @endif
            </div>
        </div>
    </form>
    @if($selectedClient || $selectedBrand)
        <p class="workflow-hint">Showing {{ $selectedClient?->name }}@if($selectedBrand) / {{ $selectedBrand->name }}@endif. <a href="{{ route('projects.index') }}" class="text-link">View all projects</a></p>
    @endif

    <div class="management-list">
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
                                            @php
                                                $editingRecord = old('_editing') === 'projects-'.$project->id;
                                            @endphp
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
                                                        <input type="text" id="project-name-{{ $project->id }}" name="name" value="{{ $editingRecord ? old('name') : $project->name }}" required maxlength="180" aria-describedby="project-name-{{ $project->id }}-error" @if($editingRecord && $errors->has('name')) aria-invalid="true" @endif>
                                                        <x-input-error id="project-name-{{ $project->id }}-error" :messages="$editingRecord ? $errors->get('name') : []" />
                                                    </div>
                                                    <div class="form-field">
                                                        <label for="project-desc-{{ $project->id }}" class="form-label">Description</label>
                                                        <textarea id="project-desc-{{ $project->id }}" name="description" rows="3" maxlength="2000" aria-describedby="project-desc-{{ $project->id }}-error" @if($editingRecord && $errors->has('description')) aria-invalid="true" @endif>{{ $editingRecord ? old('description') : $project->description }}</textarea>
                                                        <x-input-error id="project-desc-{{ $project->id }}-error" :messages="$editingRecord ? $errors->get('description') : []" />
                                                    </div>
                                                    <div class="form-field">
                                                        <label for="project-manager-{{ $project->id }}" class="form-label">Project account manager</label>
                                                        <select id="project-manager-{{ $project->id }}" name="account_manager_id" aria-describedby="project-manager-{{ $project->id }}-error" @if($editingRecord && $errors->has('account_manager_id')) aria-invalid="true" @endif>
                                                            <option value="">Unassigned</option>
                                                            @foreach($accountManagers as $accountManager)
                                                                <option value="{{ $accountManager->id }}" @selected(($editingRecord ? old('account_manager_id') : $project->account_manager_id) == $accountManager->id)>{{ $accountManager->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <x-input-error id="project-manager-{{ $project->id }}-error" :messages="$editingRecord ? $errors->get('account_manager_id') : []" />
                                                        <p class="form-help">Changing this assignment updates project and review access immediately.</p>
                                                    </div>
                                                    <fieldset class="form-field">
                                                        <legend class="form-label mb-2">Assigned designers</legend>
                                                        <input type="hidden" name="designer_ids" value="">
                                                        <div class="selection-list">
                                                            @forelse($designers as $designer)
                                                                <label><input type="checkbox" name="designer_ids[]" value="{{ $designer->id }}" @checked($editingRecord ? in_array($designer->id, (array) old('designer_ids', [])) : $project->designers->contains('id', $designer->id))><span>{{ $designer->name }}</span></label>
                                                            @empty
                                                                <p class="form-help">No active designers available.</p>
                                                            @endforelse
                                                        </div>
                                                    </fieldset>
                                                    <p class="form-help">Client and brand stay fixed so existing assets keep their access permissions.</p>
                                                    <div class="form-actions">
                                                        <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                                        <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                                                    </div>
                                                </form>
                                            </details>
                                        @endcan
                                        @can('delete', $project)
                                            @php
                                                $deletingRecord = old('_editing') === 'projects-delete-'.$project->id;
                                            @endphp
                                            <details class="inline-editor" @if($deletingRecord) open @endif>
                                                <summary>More</summary>
                                                <form method="POST" action="{{ route('projects.destroy', $project) }}" class="danger-zone">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="_editing" value="projects-delete-{{ $project->id }}">
                                                    <strong>Delete {{ $project->name }}?</strong>
                                                    <p class="form-help">This permanently removes the project and its assets. Download any files you need first.</p>
                                                    <div class="form-field">
                                                        <label for="delete-project-{{ $project->id }}" class="form-label">Type the project name to confirm</label>
                                                        <input type="text" id="delete-project-{{ $project->id }}" name="confirm_name" value="{{ $deletingRecord ? old('confirm_name') : '' }}" required maxlength="180" autocomplete="off" aria-describedby="delete-project-{{ $project->id }}-error" @if($deletingRecord && $errors->has('confirm_name')) aria-invalid="true" @endif>
                                                        <x-input-error id="delete-project-{{ $project->id }}-error" :messages="$deletingRecord ? $errors->get('confirm_name') : []" />
                                                    </div>
                                                    <div class="form-actions">
                                                        <button type="submit" class="btn btn-danger btn-sm">Delete project</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" data-close-panel>Cancel</button>
                                                    </div>
                                                </form>
                                            </details>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="table-empty">{{ request()->anyFilled(['q', 'client_id', 'brand_id']) ? 'No projects match this view. Clear the search or choose another client or brand.' : (auth()->user()->isAdmin() ? 'No projects yet. Add a project and assign its team to get started.' : 'No projects assigned yet. Ask an administrator to assign a project to your account.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @can('create', \App\Models\Project::class)
            @if($clients->isNotEmpty())
                <details class="panel creation-panel" id="new-project" @if(($errors->any() && !old('_editing')) || request()->boolean('create')) open @endif>
                    <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add project</span><span class="form-help">Choose a brand and assign the team</span></summary>
                    @php
                        $newClientId = old('_editing') ? '' : old('client_id', $selectedBrand?->client_id ?? $selectedClient?->id ?? ($clients->count() === 1 ? $clients->first()->id : ''));
                        $newBrandId = old('_editing') ? '' : old('brand_id', $selectedBrand?->id ?? '');
                    @endphp
                    <form method="POST" action="{{ route('projects.store') }}" class="panel-body form-stack" x-data="{ client: @js((string) $newClientId), brand: @js((string) $newBrandId) }">
                        @csrf
                        <div class="form-row">
                            <div class="form-field">
                                <label for="project-name" class="form-label">Project name</label>
                                <input type="text" id="project-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="180" placeholder="For example: Holiday campaign" aria-describedby="project-name-error" @if(!old('_editing') && $errors->has('name')) aria-invalid="true" @endif>
                                <x-input-error id="project-name-error" :messages="!old('_editing') ? $errors->get('name') : []" />
                            </div>
                            <div class="form-field">
                                <label for="project-manager" class="form-label">Project account manager</label>
                                <select id="project-manager" name="account_manager_id" aria-describedby="project-manager-error" @if(!old('_editing') && $errors->has('account_manager_id')) aria-invalid="true" @endif>
                                    <option value="">Assign later</option>
                                    @foreach($accountManagers as $accountManager)
                                        <option value="{{ $accountManager->id }}" @selected((old('_editing') ? '' : old('account_manager_id')) == $accountManager->id)>{{ $accountManager->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error id="project-manager-error" :messages="!old('_editing') ? $errors->get('account_manager_id') : []" />
                                <p class="form-help">Choose who approves this project's uploads. Assign later allows drafts only.</p>
                                @if($accountManagers->isEmpty())
                                    <p class="form-help"><a href="{{ route('users.index') }}" class="text-link">Add an active account manager in People & access.</a></p>
                                @endif
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="client-id" class="form-label">Client account</label>
                                <select id="client-id" name="client_id" required x-model="client" @change="brand = ''" aria-describedby="client-id-error" @if(!old('_editing') && $errors->has('client_id')) aria-invalid="true" @endif>
                                    <option value="">Select a client</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" @selected($newClientId == $client->id)>{{ $client->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error id="client-id-error" :messages="!old('_editing') ? $errors->get('client_id') : []" />
                            </div>
                            <div class="form-field">
                                <label for="brand-id" class="form-label">Brand</label>
                                <select id="brand-id" name="brand_id" required x-model="brand" :disabled="!client" aria-describedby="brand-id-error" @if(!old('_editing') && $errors->has('brand_id')) aria-invalid="true" @endif>
                                    <option value="">Select a brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" x-show="client === '{{ $brand->client_id }}'" :disabled="client !== '{{ $brand->client_id }}'" @selected($newBrandId == $brand->id)>{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error id="brand-id-error" :messages="!old('_editing') ? $errors->get('brand_id') : []" />
                                <p class="form-help">Choose a client first. Missing a brand? <a href="{{ route('brands.index') }}" class="text-link">Add it in Brands.</a></p>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="project-description" class="form-label">Description <span class="form-help">(optional)</span></label>
                                <textarea id="project-description" name="description" rows="3" maxlength="2000" placeholder="A short brief for the team" aria-describedby="project-description-error" @if(!old('_editing') && $errors->has('description')) aria-invalid="true" @endif>{{ old('_editing') ? '' : old('description') }}</textarea>
                                <x-input-error id="project-description-error" :messages="!old('_editing') ? $errors->get('description') : []" />
                            </div>
                            <fieldset class="form-field">
                                <legend class="form-label mb-2">Assigned designers</legend>
                                <input type="hidden" name="designer_ids" value="">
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
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" @disabled($brands->isEmpty())>Create project</button>
                            <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                        </div>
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
                <p>You see the projects assigned to you. An administrator can update the project team.</p>
            </div>
        @endcan
    </div>
    <div class="pagination-wrap">{{ $projects->links() }}</div>
</x-app-layout>
