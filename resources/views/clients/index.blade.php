<x-app-layout>
    <x-page-heading title="Clients" description="Manage client contacts, then organize their work into brands and projects." eyebrow="Client accounts">
        @can('create', \App\Models\Client::class)
            <a href="#new-client" data-open-panel="new-client" class="btn btn-primary"><x-icon name="plus" />Add client</a>
        @endcan
    </x-page-heading>

    <form method="GET" action="{{ route('clients.index') }}" class="library-toolbar management-toolbar" role="search">
        <div class="filter-line">
            <div class="filter-select flex-1">
                <label for="clients-search">Find clients</label>
                <input id="clients-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search client or contact email">
            </div>
            <div class="flex gap-2 self-end">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if(request()->filled('q'))
                    <a href="{{ route('clients.index') }}" class="btn btn-quiet">Clear</a>
                @endif
            </div>
        </div>
    </form>
    @if(session('created_client_id'))
        <div class="notice"><x-icon name="brand" /><p>Continue setting up this client. <a href="{{ route('brands.index', ['client_id' => session('created_client_id'), 'create' => 1]).'#new-brand' }}" class="text-link">Add the first brand</a></p></div>
    @endif

    <div class="management-list">
        <section class="panel">
            <div class="panel-heading">
                <h2>Client accounts</h2>
                <span class="form-help">{{ number_format($clients->total()) }} {{ Str::plural('client', $clients->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Client / contact</th><th scope="col">Primary manager</th><th scope="col">Brands</th><th scope="col">Projects</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($clients as $client)
                            <tr>
                                <td>
                                    <a href="{{ route('brands.index', ['client_id' => $client->id]) }}" class="primary-cell">{{ $client->name }}</a>
                                    <div class="secondary-cell">{{ $client->contact_email ?: 'No contact email' }}</div>
                                </td>
                                <td>{{ $client->accountManager?->name ?? 'Unassigned' }}</td>
                                <td><a href="{{ route('brands.index', ['client_id' => $client->id]) }}" class="text-link">{{ number_format($client->brands_count ?? 0) }} {{ Str::plural('brand', $client->brands_count ?? 0) }}</a></td>
                                <td><a href="{{ route('projects.index', ['client_id' => $client->id]) }}" class="text-link">{{ number_format($client->projects_count ?? 0) }} {{ Str::plural('project', $client->projects_count ?? 0) }}</a></td>
                                <td>
                                    <div class="record-actions">
                                        <a href="{{ route('brands.index', ['client_id' => $client->id]) }}" class="btn btn-secondary btn-sm">View brands</a>
                                        @can('update', $client)
                                            @php($editingRecord = old('_editing') === 'clients-'.$client->id)
                                            <details class="inline-editor" @if($editingRecord) open @endif>
                                                <summary>Edit account</summary>
                                                <form method="POST" action="{{ route('clients.update', $client) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="_editing" value="clients-{{ $client->id }}">
                                                    <div class="form-field">
                                                        <label class="form-label" for="client-name-{{ $client->id }}">Client name</label>
                                                        <input type="text" id="client-name-{{ $client->id }}" name="name" value="{{ $editingRecord ? old('name') : $client->name }}" required maxlength="150" aria-describedby="client-name-{{ $client->id }}-error" @if($editingRecord && $errors->has('name')) aria-invalid="true" @endif>
                                                        <x-input-error id="client-name-{{ $client->id }}-error" :messages="$editingRecord ? $errors->get('name') : []" />
                                                    </div>
                                                    <div class="form-field">
                                                        <label class="form-label" for="client-email-{{ $client->id }}">Contact email</label>
                                                        <input id="client-email-{{ $client->id }}" type="email" name="contact_email" value="{{ $editingRecord ? old('contact_email') : $client->contact_email }}" maxlength="255" aria-describedby="client-email-{{ $client->id }}-error" @if($editingRecord && $errors->has('contact_email')) aria-invalid="true" @endif>
                                                        <x-input-error id="client-email-{{ $client->id }}-error" :messages="$editingRecord ? $errors->get('contact_email') : []" />
                                                    </div>
                                                    <div class="form-field">
                                                        <label class="form-label" for="client-manager-{{ $client->id }}">Primary manager</label>
                                                        <select id="client-manager-{{ $client->id }}" name="account_manager_id" @disabled(!auth()->user()->isAdmin()) aria-describedby="client-manager-{{ $client->id }}-error" @if($editingRecord && $errors->has('account_manager_id')) aria-invalid="true" @endif>
                                                            <option value="">Unassigned</option>
                                                            @foreach($managers as $manager)
                                                                <option value="{{ $manager->id }}" @selected(($editingRecord ? old('account_manager_id') : $client->account_manager_id) == $manager->id)>{{ $manager->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <x-input-error id="client-manager-{{ $client->id }}-error" :messages="$editingRecord ? $errors->get('account_manager_id') : []" />
                                                        @if(!auth()->user()->isAdmin())
                                                            <input type="hidden" name="account_manager_id" value="{{ $client->account_manager_id }}">
                                                            <p class="form-help">An administrator can change the primary manager.</p>
                                                        @else
                                                            <p class="form-help">Project reviewer assignments stay separate.</p>
                                                        @endif
                                                    </div>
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
                            <tr><td colspan="5" class="table-empty">{{ request()->filled('q') ? 'No clients match that search. Try a name or contact email.' : (auth()->user()->isAdmin() ? 'No client accounts yet. Choose Add client to get started.' : 'No client accounts assigned. Ask an administrator to check your client and project assignments.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @can('create', \App\Models\Client::class)
            <details class="panel creation-panel" id="new-client" @if($errors->any() && !old('_editing')) open @endif>
                <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add client</span><span class="form-help">Start a new client account</span></summary>
                <form class="panel-body form-stack" method="POST" action="{{ route('clients.store') }}">
                    @csrf
                    <div class="form-row">
                        <div class="form-field">
                            <label class="form-label" for="name">Client name</label>
                            <input id="name" type="text" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="150" placeholder="For example: Northstar Studio" aria-describedby="name-error" @if(!old('_editing') && $errors->has('name')) aria-invalid="true" @endif>
                            <x-input-error id="name-error" :messages="!old('_editing') ? $errors->get('name') : []" />
                        </div>
                        <div class="form-field">
                            <label for="contact_email" class="form-label">Contact email <span class="form-help">(optional)</span></label>
                            <input id="contact_email" name="contact_email" type="email" value="{{ old('_editing') ? '' : old('contact_email') }}" maxlength="255" placeholder="contact@client.com" aria-describedby="contact_email-error" @if(!old('_editing') && $errors->has('contact_email')) aria-invalid="true" @endif>
                            <x-input-error id="contact_email-error" :messages="!old('_editing') ? $errors->get('contact_email') : []" />
                        </div>
                    </div>
                    <div class="form-field">
                        <label for="account_manager_id" class="form-label">Primary manager</label>
                        <select id="account_manager_id" name="account_manager_id" aria-describedby="account_manager_id-error" @if(!old('_editing') && $errors->has('account_manager_id')) aria-invalid="true" @endif>
                            <option value="">Assign later</option>
                            @foreach($managers as $manager)
                                <option value="{{ $manager->id }}" @selected((old('_editing') ? '' : old('account_manager_id')) == $manager->id)>{{ $manager->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="account_manager_id-error" :messages="!old('_editing') ? $errors->get('account_manager_id') : []" />
                        <p class="form-help">The primary manager maintains client details and brands. Assign a reviewing manager separately on each project.</p>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Create client</button>
                        <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                    </div>
                </form>
            </details>
        @else
            <div class="notice notice-neutral">
                <x-icon name="info" />
                <p>You can update accounts where you are the primary manager. Other accounts are visible through your project assignments.</p>
            </div>
        @endcan

        <div class="notice notice-neutral">
            <x-icon name="info" />
            <p>After adding a client, create its <a href="{{ route('brands.index') }}" class="text-link">brands</a>. An administrator can then add <a href="{{ route('projects.index') }}" class="text-link">projects</a> and assign the team.</p>
        </div>
    </div>
    <div class="pagination-wrap">{{ $clients->links() }}</div>
</x-app-layout>
