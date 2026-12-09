<x-app-layout>
    <x-page-heading title="Brands" description="A brand keeps a client’s projects and approved files together." eyebrow="Client collections">
        @if($clients->isNotEmpty() && (!$selectedClient || $clients->contains('id', $selectedClient->id)))
            <a href="#new-brand" data-open-panel="new-brand" class="btn btn-primary"><x-icon name="plus" />Add brand</a>
        @endif
    </x-page-heading>

    <form method="GET" action="{{ route('brands.index') }}" class="library-toolbar management-toolbar" role="search">
        <div class="filter-line">
            <div class="filter-select flex-1">
                <label for="brands-search">Find brands</label>
                <input id="brands-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search brand or client">
            </div>
            @if(request()->filled('client_id'))<input type="hidden" name="client_id" value="{{ request('client_id') }}">@endif
            <div class="flex gap-2 self-end">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if(request()->filled('q') || request()->filled('client_id'))
                    <a href="{{ route('brands.index') }}" class="btn btn-quiet">Clear</a>
                @endif
            </div>
        </div>
    </form>
    @if($selectedClient)
        <p class="workflow-hint">Brands for {{ $selectedClient->name }}. <a href="{{ route('brands.index') }}" class="text-link">View all brands</a></p>
    @endif
    @if(session('created_brand_id'))
        @can('create', \App\Models\Project::class)
            <div class="notice"><x-icon name="folder" /><p>Your brand is ready. <a href="{{ route('projects.index', ['brand_id' => session('created_brand_id'), 'create' => 1]).'#new-project' }}" class="text-link">Create its first project</a></p></div>
        @endcan
    @endif

    <div class="management-list">
        <section class="panel">
            <div class="panel-heading">
                <h2>Brand directory</h2>
                <span class="form-help">{{ number_format($brands->total()) }} {{ Str::plural('brand', $brands->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Brand</th><th scope="col">Client</th><th scope="col">Projects</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($brands as $brand)
                            <tr>
                                <td><a href="{{ route('projects.index', ['brand_id' => $brand->id]) }}" class="primary-cell">{{ $brand->name }}</a></td>
                                <td>{{ $brand->client?->name }}</td>
                                <td><a href="{{ route('projects.index', ['brand_id' => $brand->id]) }}" class="text-link">{{ number_format($brand->projects_count ?? 0) }} {{ Str::plural('project', $brand->projects_count ?? 0) }}</a></td>
                                <td>
                                    <div class="record-actions">
                                        <a href="{{ route('projects.index', ['brand_id' => $brand->id]) }}" class="btn btn-secondary btn-sm">View projects</a>
                                        @can('create', \App\Models\Project::class)
                                            @if(!$brand->projects_count)
                                                <a href="{{ route('projects.index', ['brand_id' => $brand->id, 'create' => 1]).'#new-project' }}" class="text-link">Add project</a>
                                            @endif
                                        @endcan
                                        @can('update', $brand)
                                            @php($editingRecord = old('_editing') === 'brands-'.$brand->id)
                                            <details class="inline-editor" @if($editingRecord) open @endif>
                                                <summary>Edit brand</summary>
                                                <form method="POST" action="{{ route('brands.update', $brand) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="_editing" value="brands-{{ $brand->id }}">
                                                    <input type="hidden" name="client_id" value="{{ $brand->client_id }}">
                                                    <div class="form-field">
                                                        <label for="brand-name-{{ $brand->id }}" class="form-label">Brand name</label>
                                                        <input type="text" id="brand-name-{{ $brand->id }}" name="name" value="{{ $editingRecord ? old('name') : $brand->name }}" required maxlength="150" aria-describedby="brand-name-{{ $brand->id }}-error" @if($editingRecord && $errors->has('name')) aria-invalid="true" @endif>
                                                        <x-input-error id="brand-name-{{ $brand->id }}-error" :messages="$editingRecord ? $errors->get('name') : []" />
                                                    </div>
                                                    <p class="form-help">This brand stays with {{ $brand->client?->name }} so existing assets keep their access permissions.</p>
                                                    <div class="form-actions">
                                                        <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                                        <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                                                    </div>
                                                </form>
                                            </details>
                                        @else
                                            <span class="secondary-cell">Project access only</span>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">{{ request()->filled('q') ? 'No brands match that search. Try a brand or client name.' : ($clients->isNotEmpty() ? 'No brands in this view. Choose Add brand to get started.' : 'No brands are available through your current assignments.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($clients->isNotEmpty() && (!$selectedClient || $clients->contains('id', $selectedClient->id)))
            <details class="panel creation-panel" id="new-brand" @if(($errors->any() && !old('_editing')) || request()->boolean('create')) open @endif>
                <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add brand</span><span class="form-help">Link a brand to its client</span></summary>
                <form method="POST" action="{{ route('brands.store') }}" class="panel-body form-stack">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label for="brand-name" class="form-label">Brand name</label>
                            <input type="text" id="brand-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="150" placeholder="For example: Northstar Coffee" aria-describedby="brand-name-error" @if(!old('_editing') && $errors->has('name')) aria-invalid="true" @endif>
                            <x-input-error id="brand-name-error" :messages="!old('_editing') ? $errors->get('name') : []" />
                        </div>
                        <div class="form-field">
                            <label for="client-id" class="form-label">Client account</label>
                            <select id="client-id" name="client_id" required aria-describedby="client-id-error" @if(!old('_editing') && $errors->has('client_id')) aria-invalid="true" @endif>
                                <option value="">Select a client</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected((old('_editing') ? '' : old('client_id', $selectedClient?->id ?? ($clients->count() === 1 ? $clients->first()->id : ''))) == $client->id)>{{ $client->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error id="client-id-error" :messages="!old('_editing') ? $errors->get('client_id') : []" />
                        </div>
                    </div>
                    <p class="form-help">One client can have several brands. Client representatives and API developers receive access by brand.</p>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Create brand</button>
                        <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                    </div>
                </form>
            </details>
        @else
            <div class="notice notice-neutral">
                <x-icon name="info" />
                <p>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('clients.index') }}" class="text-link">Add a client account</a> before creating a brand.
                    @else
                        You can browse brands linked to your projects. Creating or editing a brand requires a primary-manager assignment on its client account.
                    @endif
                </p>
            </div>
        @endif
    </div>
    <div class="pagination-wrap">{{ $brands->links() }}</div>
</x-app-layout>
