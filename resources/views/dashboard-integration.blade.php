<x-app-layout>
    <x-page-heading title="Your API workspace." description="Manage the tokens and brand access your application uses to retrieve approved media." eyebrow="Integration overview">
        <a href="{{ route('tokens.index') }}" class="btn btn-primary"><x-icon name="key"/>Manage API access</a>
    </x-page-heading>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-7">
        <x-stat-card label="Active tokens" :value="$tokenStats['active']" hint="Available for authenticated requests" icon="key"/>
        <x-stat-card label="Assigned brands" :value="$permittedBrands->count()" hint="Approved assets available through the API" icon="brand"/>
        <x-stat-card label="Expired tokens" :value="$tokenStats['expired']" hint="Create a new token to restore an integration" icon="clock"/>
    </div>

    @if($permittedBrands->isEmpty())
        <div class="notice notice-warning"><x-icon name="lock"/><div><strong>Your account needs brand access.</strong><p>Ask an administrator to assign brands to your account under People & access. Requests will return no assets until you have an assigned brand with approved media.</p></div></div>
    @endif

    <div class="management-grid">
        <section class="panel">
            <div class="panel-heading"><h2>Make an API request</h2><span class="tag">Bearer token</span></div>
            <div class="panel-body">
                <p class="form-help mb-4">Create a token under API access, then use it in your application’s Authorization header.</p>
                <pre class="code-block">curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     "{{ url('/api/assets') }}"</pre>
                <div class="table-wrap mt-5">
                    <table class="data-table !whitespace-normal">
                        <thead><tr><th scope="col">Endpoint</th><th scope="col">Returns</th></tr></thead>
                        <tbody>
                            <tr><td class="mono break-all w-1/2">GET /api/assets</td><td>Paginated approved assets</td></tr>
                            <tr><td class="mono break-all w-1/2">GET /api/assets/{id}</td><td>Approved asset metadata</td></tr>
                            <tr><td class="mono break-all w-1/2">GET /api/assets/{id}/download</td><td>The current approved file</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="form-help mt-4">Metadata requires the assets:read permission. Files require assets:download. Tokens only grant access to your assigned brands and to current, approved assets within their usage dates.</p>
            </div>
        </section>
        <aside class="panel">
            <div class="panel-heading"><h2>Your assigned brands</h2><x-icon name="brand"/></div>
            <div class="panel-body">
                @if($permittedBrands->isNotEmpty())
                    <ul class="flex flex-col gap-3 text-sm">
                        @foreach($permittedBrands as $brand)
                            <li><strong>{{ $brand->name }}</strong><p class="form-help">{{ $brand->client?->name }}</p></li>
                        @endforeach
                    </ul>
                @else
                    <p class="form-help">No brands assigned yet.</p>
                @endif
                <p class="form-help mt-5">An administrator manages these assignments. Revoking a token immediately stops requests that use it.</p>
                <a href="{{ route('tokens.index') }}" class="text-link inline-flex items-center gap-2 mt-4">Open API access</a>
            </div>
        </aside>
    </div>
    <x-workspace-guide/>
</x-app-layout>
