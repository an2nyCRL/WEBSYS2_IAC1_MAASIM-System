<x-app-layout>
    <x-page-heading title="Good work starts with a brief." description="Give every asset a project, an account manager, and the designers who will bring it to life." eyebrow="Project directory">
        @if($clients->isNotEmpty())
            <a href="#new-project" class="btn btn-primary"><x-icon name="plus"/>Add project</a>
        @endif
    </x-page-heading>
    <div class="management-grid">
        <section class="panel">
            <div class="panel-heading"><h2>Projects</h2><x-icon name="folder"/></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Project</th><th scope="col">Account manager</th><th scope="col">Assets</th><th scope="col"></th></tr></thead>
                    <tbody>
                        @forelse($projects as $project)
                            <tr>
                                <td>
                                    <a href="{{ route('assets.index', ['project_id' => $project->id]) }}" class="primary-cell">{{ $project->name }}</a>
                                    <div class="secondary-cell">{{ $project->client?->name }}</div>
                                    <div class="secondary-cell">{{ $project->brand?->name }}</div>
                                </td>
                                <td>{{ $project->accountManager?->name ?? 'Unassigned' }}</td>
                                <td>{{ $project->assets_count ?? 0 }}</td>
                                <td>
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
                                                    <textarea id="project-desc-{{ $project->id }}" name="description" rows="2" maxlength="2000">{{ $editingRecord ? old('description') : $project->description }}</textarea>
                                                </div>
                                                <div class="form-field">
                                                    @if(auth()->user()->isAdmin())
                                                        <label for="project-manager-{{ $project->id }}" class="form-label">Project account manager</label>
                                                        <select id="project-manager-{{ $project->id }}" name="account_manager_id">
                                                            <option value="">Unassigned</option>
                                                            @foreach($accountManagers as $accountManager)
                                                                <option value="{{ $accountManager->id }}" @selected(($editingRecord ? old('account_manager_id') : $project->account_manager_id) == $accountManager->id)>{{ $accountManager->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <p class="form-help">This manager can see the project’s assets and review submissions. Saving a new assignment updates access immediately.</p>
                                                    @else
                                                        <span class="form-label">Project account manager</span>
                                                        <p class="text-sm">{{ $project->accountManager?->name ?? 'Unassigned' }}</p>
                                                        <p class="form-help">An administrator can change the project’s account manager.</p>
                                                    @endif
                                                </div>
                                                <div class="form-field">
                                                    <span class="form-label">Assigned designers</span>
                                                    <div class="selection-list">
                                                        @foreach($designers as $designer)
                                                            <label><input type="checkbox" name="designer_ids[]" value="{{ $designer->id }}" @checked($editingRecord ? in_array($designer->id, (array) old('designer_ids', [])) : $project->designers->contains('id', $designer->id))><span>{{ $designer->name }}</span></label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <p class="form-help">Client and brand ownership stay fixed to preserve the asset collection’s access history.</p>
                                                <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                            </form>
                                        </details>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">{{ auth()->user()->isAdmin() ? 'Create a project and assign an account manager and designers to get started.' : 'No projects assigned yet. Ask an administrator to assign a project to your account.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @if($clients->isNotEmpty())
            <aside class="panel" id="new-project">
                <div class="panel-heading"><h2>Add a project</h2></div>
                <form method="POST" action="{{ route('projects.store') }}" class="panel-body form-stack" x-data="{ client: @js((string) (old('_editing') ? '' : old('client_id', ''))), brand: @js((string) (old('_editing') ? '' : old('brand_id', ''))) }">
                    @csrf
                    <div class="form-field">
                        <label for="project-name" class="form-label">Project name</label>
                        <input type="text" id="project-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="180" placeholder="For example: Holiday campaign">
                    </div>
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
                    </div>
                    <div class="form-field">
                        @if(auth()->user()->isAdmin())
                            <label for="project-manager" class="form-label">Project account manager</label>
                            <select id="project-manager" name="account_manager_id">
                                <option value="">Unassigned</option>
                                @foreach($accountManagers as $accountManager)
                                    <option value="{{ $accountManager->id }}" @selected((old('_editing') ? '' : old('account_manager_id')) == $accountManager->id)>{{ $accountManager->name }}</option>
                                @endforeach
                            </select>
                            <p class="form-help">Assign the manager who will see this project in their workspace and review its assets.</p>
                            @if($accountManagers->isEmpty())
                                <p class="form-help">No active account managers yet. <a href="{{ route('users.index') }}" class="text-link">Add one under People & access.</a></p>
                            @endif
                        @else
                            <span class="form-label">Project account manager</span>
                            <p class="text-sm">{{ auth()->user()->name }}</p>
                            <p class="form-help">You will manage this project. An administrator can reassign it later.</p>
                        @endif
                    </div>
                    <div class="form-field">
                        <label for="project-description" class="form-label">Description</label>
                        <textarea id="project-description" name="description" rows="2" maxlength="2000" placeholder="What is this project about?">{{ old('_editing') ? '' : old('description') }}</textarea>
                    </div>
                    <div class="form-field">
                        <span class="form-label">Assigned designers</span>
                        <div class="selection-list">
                            @foreach($designers as $designer)
                                <label><input type="checkbox" name="designer_ids[]" value="{{ $designer->id }}" @checked(in_array($designer->id, (array) (old('_editing') ? [] : old('designer_ids', []))))><span>{{ $designer->name }}</span></label>
                            @endforeach
                        </div>
                        <p class="form-help">Assigned designers can upload work to this project.</p>
                    </div>
                    <button type="submit" class="btn btn-primary"><x-icon name="plus"/>Create project</button>
                </form>
            </aside>
        @else
            <aside class="panel">
                <div class="panel-heading"><h2>{{ auth()->user()->isAdmin() ? 'Start with a client' : 'Your project assignments' }}</h2></div>
                <div class="panel-body">
                    @if(auth()->user()->isAdmin())
                        <p class="form-help">Add a client account and a brand before creating a project.</p>
                        <a href="{{ route('clients.index') }}" class="text-link inline-flex items-center gap-2 mt-4">Open Clients<x-icon name="arrow" class="!w-3 !h-3"/></a>
                    @else
                        <p class="form-help">You can manage the projects assigned to you and review their assets. To create new projects, an administrator must also assign you as the client’s primary manager.</p>
                    @endif
                </div>
            </aside>
        @endif
    </div>
    <div class="pagination-wrap">{{ $projects->links() }}</div>
</x-app-layout>
