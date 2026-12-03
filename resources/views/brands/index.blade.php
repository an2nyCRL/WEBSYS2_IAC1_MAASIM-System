<x-app-layout>
    <x-page-heading title="Brands" description="Organize client projects and control which collections external accounts can access." eyebrow="Client collections" />

    <div class="management-list">
        @if($clients->isNotEmpty())
            <details class="panel creation-panel" id="new-brand" @if($errors->any() && !old('_editing')) open @endif>
                <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add brand</span><span class="form-help">Link a brand to its client</span></summary>
                <form method="POST" action="{{ route('brands.store') }}" class="panel-body form-stack">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label for="brand-name" class="form-label">Brand name</label>
                            <input type="text" id="brand-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="150" placeholder="For example: Northstar Coffee">
                        </div>
                        <div class="form-field">
                            <label for="client-id" class="form-label">Client account</label>
                            <select id="client-id" name="client_id" required>
                                <option value="">Select a client</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected((old('_editing') ? '' : old('client_id')) == $client->id)>{{ $client->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="form-help">One client can have several brands. Client representatives and API developers receive access by brand.</p>
                    <div><button class="btn btn-primary" type="submit">Create brand</button></div>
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
                                <td><a href="{{ route('assets.index', ['brand_id' => $brand->id]) }}" class="primary-cell">{{ $brand->name }}</a></td>
                                <td>{{ $brand->client?->name }}</td>
                                <td>{{ number_format($brand->projects_count ?? 0) }}</td>
                                <td>
                                    <div class="record-actions">
                                        <a href="{{ route('assets.index', ['brand_id' => $brand->id]) }}" class="btn btn-secondary btn-sm">Open library</a>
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
                                                        <input type="text" id="brand-name-{{ $brand->id }}" name="name" value="{{ $editingRecord ? old('name') : $brand->name }}" required maxlength="150">
                                                    </div>
                                                    <p class="form-help">This brand stays with {{ $brand->client?->name }} so existing assets keep their access permissions.</p>
                                                    <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="secondary-cell">Project access only</span>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">{{ $clients->isNotEmpty() ? 'No brands yet. Add a brand above, then create a project for its assets.' : 'No brands are available through your current assignments.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="pagination-wrap">{{ $brands->links() }}</div>
</x-app-layout>
