<x-app-layout>
    <x-page-heading title="API access" description="Create access tokens for integrations that use approved assets." eyebrow="Integrations" />

    @if(session('token'))
        <section class="token-reveal" x-data="clipboard" aria-labelledby="new-token-heading">
            <div class="section-heading">
                <div>
                    <h2 id="new-token-heading">Your new API token</h2>
                    <p>Copy it now. The complete token is shown only once.</p>
                </div>
                <button type="button" class="btn btn-secondary" @click="copy($refs.tokenValue.textContent)">
                    <x-icon name="key" /><span x-text="copied ? 'Copied' : 'Copy token'">Copy token</span>
                </button>
            </div>
            <code x-ref="tokenValue" class="token-value">{{ session('token') }}</code>
            <p class="form-help mt-3" aria-live="polite" x-show="copied" x-cloak>Token copied. Store it securely in your integration's settings.</p>
            <p class="form-help mt-3" role="alert" x-show="error" x-text="error" x-cloak></p>
        </section>
    @endif

    <div class="management-list">
        <details class="panel creation-panel" id="new-token" @if($errors->any()) open @endif>
            <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Create token</span><span class="form-help">Choose access and an expiry date</span></summary>
            <form method="POST" action="{{ route('tokens.store') }}" class="panel-body form-stack">
                @csrf
                <div class="form-row">
                    @if(auth()->user()->isAdmin())
                        <div class="form-field">
                            <label for="integration-user" class="form-label">Integration account</label>
                            <select id="integration-user" name="integration_user_id" required>
                                <option value="">Select an integration</option>
                                @foreach($integrationUsers as $integration)
                                    <option value="{{ $integration->id }}" @selected(old('integration_user_id') == $integration->id) @disabled($integration->brands->isEmpty())>{{ $integration->name }} — {{ $integration->email }}{{ $integration->brands->isEmpty() ? ' (assign brands first)' : '' }}</option>
                                @endforeach
                            </select>
                            <p class="form-help">Need an account? Create an API Developer and assign brands in <a href="{{ route('users.index') }}" class="text-link">People & access</a>.</p>
                        </div>
                    @else
                        <input type="hidden" name="integration_user_id" value="{{ auth()->id() }}">
                    @endif
                    <div class="form-field">
                        <label for="token-name" class="form-label">Token name</label>
                        <input type="text" id="token-name" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="For example: Campaign delivery">
                        <p class="form-help">Use a name that identifies the integration or device.</p>
                    </div>
                </div>
                <div class="form-row">
                    <fieldset class="form-field">
                        <legend class="form-label mb-2">Allowed actions</legend>
                        <label class="checkbox-line"><input type="checkbox" name="abilities[]" value="assets:read" @checked(in_array('assets:read', (array) old('abilities', session()->hasOldInput() ? [] : ['assets:read', 'assets:download'])))><span>Read asset metadata</span></label>
                        <label class="checkbox-line"><input type="checkbox" name="abilities[]" value="assets:download" @checked(in_array('assets:download', (array) old('abilities', session()->hasOldInput() ? [] : ['assets:read', 'assets:download'])))><span>Download approved files</span></label>
                        <p class="form-help">Choose at least one action. Brand assignments still apply to every request.</p>
                    </fieldset>
                    <div class="form-field">
                        <label for="token-expiry" class="form-label">Expires after</label>
                        <select id="token-expiry" name="expires_in" required>
                            @foreach([7, 30, 90, 365] as $days)
                                <option value="{{ $days }}" @selected(old('expires_in', 30) == $days)>{{ $days }} days</option>
                            @endforeach
                        </select>
                        <p class="form-help">After expiry, create a replacement token and update your integration.</p>
                    </div>
                </div>
                @if($integrationUsers->every(fn ($integration) => $integration->brands->isEmpty()))
                    <div class="notice notice-warning">
                        <x-icon name="info" />
                        <p>{{ auth()->user()->isAdmin() ? 'Assign at least one brand to an active API Developer before creating a token.' : 'Your account has no assigned brands. Ask an administrator to assign brand access before creating a token.' }}</p>
                    </div>
                @endif
                <div><button type="submit" class="btn btn-primary" @disabled($integrationUsers->every(fn ($integration) => $integration->brands->isEmpty()))><x-icon name="key" />Create token</button></div>
            </form>
        </details>

        <section class="panel">
            <div class="panel-heading">
                <h2>Access tokens</h2>
                <span class="form-help">{{ number_format($tokens->total()) }} {{ Str::plural('token', $tokens->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Token / integration</th><th scope="col">Allowed actions</th><th scope="col">Expires</th><th scope="col">Last used</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($tokens as $token)
                            <tr>
                                <td>
                                    <div class="primary-cell">{{ $token->name }}</div>
                                    <div class="secondary-cell">{{ $token->tokenable?->name ?? auth()->user()->name }}</div>
                                    <div class="secondary-cell">{{ $token->tokenable?->brands->pluck('name')->join(', ') ?: 'No brands assigned' }}</div>
                                </td>
                                <td>
                                    @foreach($token->abilities ?? [] as $ability)
                                        <div>{{ ['assets:read' => 'Read metadata', 'assets:download' => 'Download files'][$ability] ?? $ability }}</div>
                                    @endforeach
                                </td>
                                <td>
                                    {{ $token->expires_at?->format('M j, Y') ?? 'No expiry' }}
                                    @if($token->expires_at?->isPast())
                                        <div class="secondary-cell"><span class="badge badge-expired">Expired</span></div>
                                    @endif
                                </td>
                                <td>
                                    @if($token->last_used_at)
                                        <time datetime="{{ $token->last_used_at->toIso8601String() }}" title="{{ $token->last_used_at->format('M j, Y g:i A') }}">{{ $token->last_used_at->diffForHumans() }}</time>
                                    @else
                                        <span class="secondary-cell">Not used yet</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('tokens.destroy', $token) }}" data-confirm="Revoke this token? Any integration using it will lose access immediately.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Revoke</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="table-empty">No tokens yet. Create one above to connect an authorized integration.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="pagination-wrap">{{ $tokens->links() }}</div>

        <section class="panel">
            <div class="panel-heading"><h2>Make your first request</h2><span class="tag">Bearer token</span></div>
            <div class="panel-body form-stack">
                <p class="form-help">Replace YOUR_TOKEN with your token. Only approved, available files from the integration account's assigned brands are returned.</p>
                <pre class="code-block">curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     "{{ url('/api/assets') }}"</pre>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Endpoint</th><th scope="col">Response</th></tr></thead>
                        <tbody>
                            <tr><td class="mono">GET /api/assets</td><td>Approved assets, paginated as JSON</td></tr>
                            <tr><td class="mono">GET /api/assets/{id}</td><td>One approved asset's metadata</td></tr>
                            <tr><td class="mono">GET /api/assets/{id}/download</td><td>The current approved file</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="form-help">Keep tokens in server settings. Revoke a token if it is shared accidentally or the integration no longer needs access.</p>
            </div>
        </section>
    </div>
</x-app-layout>
