<aside id="workspace-navigation" x-ref="navigation" class="app-sidebar" :class="{ 'is-open': navOpen }" :inert="isMobile && !navOpen" aria-label="Workspace navigation">
    <a x-ref="navFirstLink" href="{{ route('dashboard') }}" class="brand-lockup">
        <span class="brand-mark"><x-application-logo class="w-7 h-7"/></span>
        <span><span class="brand-word">MAASIM</span><span class="brand-subtitle">Media workspace</span></span>
    </a>
    <button type="button" class="icon-button sidebar-close" @click="closeNavigation()" aria-label="Close navigation"><x-icon name="close"/></button>
    <div class="workspace-chip">
        Signed in as
        <strong>{{ auth()->user()->role->label() }}</strong>
    </div>
    <nav class="sidebar-links" aria-label="Main navigation">
        <p class="nav-section-label">Workspace</p>
        <a href="{{ route('dashboard') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="grid"/>Overview</a>
        @can('view-web-assets')
            <a href="{{ route('assets.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('assets.index', 'assets.show', 'assets.edit')]) @if(request()->routeIs('assets.index', 'assets.show', 'assets.edit')) aria-current="page" @endif><x-icon name="image"/>Asset library</a>
        @endcan
        @can('create', \App\Models\Asset::class)
            <a href="{{ route('assets.create') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('assets.create')]) @if(request()->routeIs('assets.create')) aria-current="page" @endif><x-icon name="upload"/>Upload asset</a>
        @endcan
        @can('manage-clients')
            <a href="{{ route('approvals.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('approvals.*')]) @if(request()->routeIs('approvals.*')) aria-current="page" @endif><x-icon name="review"/>Approval queue</a>
        @endcan
        @can('manage-projects')
            <a href="{{ route('projects.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('projects.*')]) @if(request()->routeIs('projects.*')) aria-current="page" @endif><x-icon name="folder"/>Projects</a>
        @endcan
        @can('view-reports')
            <a href="{{ route('reports.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('reports.*')]) @if(request()->routeIs('reports.*')) aria-current="page" @endif><x-icon name="chart"/>Reports</a>
        @endcan
        @can('manage-clients')
            <div class="nav-divider"></div>
            <p class="nav-section-label">Organization</p>
            <a href="{{ route('clients.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('clients.*')]) @if(request()->routeIs('clients.*')) aria-current="page" @endif><x-icon name="building"/>Clients</a>
            <a href="{{ route('brands.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('brands.*')]) @if(request()->routeIs('brands.*')) aria-current="page" @endif><x-icon name="brand"/>Brands</a>
        @endcan
        @can('manage-tags')
            <a href="{{ route('tags.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('tags.*')]) @if(request()->routeIs('tags.*')) aria-current="page" @endif><x-icon name="tag"/>Tags</a>
        @endcan
        @can('manage-users')
            <a href="{{ route('users.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('users.*')]) @if(request()->routeIs('users.*')) aria-current="page" @endif><x-icon name="users"/>People & access</a>
        @endcan
        @can('manage-tokens')
            <div class="nav-divider"></div>
            <p class="nav-section-label">Integrations</p>
            <a href="{{ route('tokens.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('tokens.*')]) @if(request()->routeIs('tokens.*')) aria-current="page" @endif><x-icon name="key"/>API access</a>
        @endcan
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-profile">
            <a href="{{ route('profile.edit') }}" class="avatar" aria-label="Edit profile">{{ strtoupper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</a>
            <a href="{{ route('profile.edit') }}" class="flex-1 min-w-0">
                <div class="sidebar-profile-name">{{ auth()->user()->name }}</div>
                <div class="sidebar-profile-role">Profile & settings</div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-button" aria-label="Log out"><x-icon name="logout"/></button>
            </form>
        </div>
    </div>
</aside>
