<x-app-layout>
    <x-page-heading title="People & access" description="Give each person the role and brand access they need." eyebrow="Workspace administration">
        @if($pendingCount && request('role') !== 'pending')
            <a href="{{ route('users.index', ['role' => 'pending']) }}" class="btn btn-secondary">Pending accounts <span class="tag">{{ $pendingCount }}</span></a>
        @endif
        <a href="#new-user" data-open-panel="new-user" class="btn btn-primary"><x-icon name="plus" />Add person</a>
    </x-page-heading>

    <form method="GET" action="{{ route('users.index') }}" class="library-toolbar management-toolbar" role="search">
        <div class="filter-line">
            <div class="filter-select flex-1">
                <label for="people-search">Find a person</label>
                <input id="people-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search by name or email">
            </div>
            <div class="filter-select">
                <label for="people-role">Role</label>
                <select id="people-role" name="role">
                    <option value="">All roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 self-end">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if(request()->anyFilled(['q', 'role']))
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="management-list">
        <section class="panel">
            <div class="panel-heading">
                <h2>Workspace members</h2>
                <span class="form-help">{{ number_format($users->total()) }} {{ Str::plural('person', $users->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Person</th><th scope="col">Role / brand access</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($users as $member)
                            <tr>
                                <td>
                                    <div class="primary-cell">{{ $member->name }} @if($member->id === auth()->id())<span class="tag">You</span>@endif</div>
                                    <div class="secondary-cell">{{ $member->email }}</div>
                                </td>
                                <td>
                                    {{ $member->role->label() }}
                                    @if($member->isClientRep() || $member->isApiDeveloper())
                                        <div class="secondary-cell">{{ $member->brands->pluck('name')->join(', ') ?: 'No brands assigned' }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($member->is_active && $member->isPending())
                                        <span class="badge badge-pending">Awaiting role</span>
                                    @else
                                        <x-status-badge :status="$member->is_active ? 'active' : 'inactive'" />
                                    @endif
                                </td>
                                <td>
                                    @php($editingRecord = old('_editing') === 'users-'.$member->id)
                                    <details class="inline-editor" @if($editingRecord) open @endif>
                                        <summary>{{ $member->isPending() ? 'Assign role' : 'Edit access' }}</summary>
                                        <form method="POST" action="{{ route('users.update', $member) }}" x-data="{ role: @js($editingRecord ? old('role') : $member->role->value), active: @js((bool) ($editingRecord ? old('is_active', false) : $member->is_active)) }" :data-confirm="!active ? 'Deactivate this account? The person will lose workspace access and their API tokens will be revoked.' : null">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="_editing" value="users-{{ $member->id }}">
                                            <div class="form-field">
                                                <label for="member-name-{{ $member->id }}" class="form-label">Full name</label>
                                                <input type="text" id="member-name-{{ $member->id }}" name="name" value="{{ $editingRecord ? old('name') : $member->name }}" required maxlength="150" aria-describedby="member-name-{{ $member->id }}-error" @if($editingRecord && $errors->has('name')) aria-invalid="true" @endif>
                                                <x-input-error id="member-name-{{ $member->id }}-error" :messages="$editingRecord ? $errors->get('name') : []" />
                                            </div>
                                            <div class="form-field">
                                                <label for="member-email-{{ $member->id }}" class="form-label">Email address</label>
                                                <input id="member-email-{{ $member->id }}" name="email" type="email" value="{{ $editingRecord ? old('email') : $member->email }}" required maxlength="255" aria-describedby="member-email-{{ $member->id }}-error" @if($editingRecord && $errors->has('email')) aria-invalid="true" @endif>
                                                <x-input-error id="member-email-{{ $member->id }}-error" :messages="$editingRecord ? $errors->get('email') : []" />
                                            </div>
                                            <div class="form-field">
                                                <label for="member-role-{{ $member->id }}" class="form-label">Role</label>
                                                <select id="member-role-{{ $member->id }}" name="role" x-model="role" required aria-describedby="member-role-{{ $member->id }}-error" @if($editingRecord && $errors->has('role')) aria-invalid="true" @endif>
                                                    @foreach($roles as $role)
                                                        <option value="{{ $role->value }}" @selected($editingRecord ? old('role') === $role->value : $member->role === $role)>{{ $role->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <x-input-error id="member-role-{{ $member->id }}-error" :messages="$editingRecord ? $errors->get('role') : []" />
                                                <p class="form-help" x-show="role === 'pending'">Pending accounts cannot enter the workspace until a role is assigned.</p>
                                                <p class="form-help" x-show="['account_manager', 'lead_designer'].includes(role)">Use Projects to manage this person's project assignments.</p>
                                            </div>
                                            <fieldset x-show="['client_rep', 'api_developer'].includes(role)" :disabled="!['client_rep', 'api_developer'].includes(role)" class="form-field">
                                                <legend class="form-label mb-2">Permitted brands</legend>
                                                <div class="selection-list">
                                                    @forelse($brands as $brand)
                                                        <label><input type="checkbox" name="brand_ids[]" value="{{ $brand->id }}" @checked($editingRecord ? in_array($brand->id, (array) old('brand_ids', [])) : $member->brands->contains('id', $brand->id))><span>{{ $brand->client?->name }} / {{ $brand->name }}</span></label>
                                                    @empty
                                                        <p class="form-help">No brands available.</p>
                                                    @endforelse
                                                </div>
                                                <p class="form-help">No selection means no external asset access.</p>
                                            </fieldset>
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" x-model="active" @checked($editingRecord ? old('is_active', false) : $member->is_active)><span>Account is active</span></label>
                                            <p class="form-help">Saving access changes revokes this person's existing API tokens and other sessions. Changing their role can also remove assignments.</p>
                                            <div class="form-actions">
                                                <button type="submit" class="btn btn-primary btn-sm">Save access</button>
                                                <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                                            </div>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">{{ request()->anyFilled(['q', 'role']) ? 'No people match this view. Change the role or clear the search.' : 'No workspace members to display.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <details class="panel creation-panel" id="new-user" @if($errors->any() && !old('_editing')) open @endif>
            <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add person</span><span class="form-help">Create an account and choose its access</span></summary>
            <form method="POST" action="{{ route('users.store') }}" class="panel-body form-stack" x-data="{ role: @js(old('_editing') ? 'pending' : old('role', 'pending')) }">
                @csrf
                <div class="form-row">
                    <div class="form-field">
                        <label for="person-name" class="form-label">Full name</label>
                        <input type="text" id="person-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="150" autocomplete="off" aria-describedby="person-name-error" @if(!old('_editing') && $errors->has('name')) aria-invalid="true" @endif>
                        <x-input-error id="person-name-error" :messages="!old('_editing') ? $errors->get('name') : []" />
                    </div>
                    <div class="form-field">
                        <label for="person-email" class="form-label">Email address</label>
                        <input id="person-email" name="email" type="email" value="{{ old('_editing') ? '' : old('email') }}" required maxlength="255" autocomplete="off" aria-describedby="person-email-error" @if(!old('_editing') && $errors->has('email')) aria-invalid="true" @endif>
                        <x-input-error id="person-email-error" :messages="!old('_editing') ? $errors->get('email') : []" />
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-field">
                        <label for="person-password" class="form-label">Initial password</label>
                        <input id="person-password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="person-password-error" @if(!old('_editing') && $errors->has('password')) aria-invalid="true" @endif>
                        <x-input-error id="person-password-error" :messages="!old('_editing') ? $errors->get('password') : []" />
                        <p class="form-help">At least 8 characters. Share it securely; the account holder can change it in their profile.</p>
                    </div>
                    <div class="form-field">
                        <label for="person-role" class="form-label">Role</label>
                        <select id="person-role" name="role" x-model="role" required aria-describedby="person-role-error" @if(!old('_editing') && $errors->has('role')) aria-invalid="true" @endif>
                            @foreach($roles as $role)
                                <option value="{{ $role->value }}" @selected((old('_editing') ? 'pending' : old('role', 'pending')) === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="person-role-error" :messages="!old('_editing') ? $errors->get('role') : []" />
                        <p class="form-help" x-show="role === 'pending'">Pending accounts can sign in, but cannot access the workspace until you assign a role.</p>
                        <p class="form-help" x-show="['account_manager', 'lead_designer'].includes(role)">Assign this person to projects after creating their account.</p>
                        <p class="form-help" x-show="role === 'admin'">Administrators manage people, client accounts, and project assignments.</p>
                    </div>
                </div>
                <fieldset x-show="['client_rep', 'api_developer'].includes(role)" :disabled="!['client_rep', 'api_developer'].includes(role)" class="form-field">
                    <legend class="form-label mb-2">Permitted brands</legend>
                    <div class="selection-list">
                        @forelse($brands as $brand)
                            <label><input type="checkbox" name="brand_ids[]" value="{{ $brand->id }}" @checked(in_array($brand->id, (array) (old('_editing') ? [] : old('brand_ids', []))))><span>{{ $brand->client?->name }} / {{ $brand->name }}</span></label>
                        @empty
                            <p class="form-help">No brands yet. Create a brand before assigning external access.</p>
                        @endforelse
                    </div>
                    <p class="form-help">Client representatives see approved, available files for these brands. API developers can access them through authorized API tokens.</p>
                </fieldset>
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" @checked(old('_editing') ? true : old('is_active', true))><span>Allow this person to sign in</span></label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create account</button>
                    <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                </div>
            </form>
        </details>
    </div>
    <div class="pagination-wrap">{{ $users->links() }}</div>
</x-app-layout>
