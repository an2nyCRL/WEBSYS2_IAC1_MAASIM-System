<aside id="workspace-navigation" class="app-sidebar" :class="{ 'is-open': navOpen }" :inert="isMobile && !navOpen">
    <a x-ref="navFirstLink" href="{{ route('dashboard') }}" class="brand-lockup">
        <span class="brand-mark"><x-application-logo class="w-7 h-7"/></span>
        <span><span class="brand-word">MAASIM</span><span class="brand-subtitle block">Creative operations</span></span>
    </a>
    <div class="workspace-chip"><span class="workspace-dot"></span><span>Agency workspace</span><x-icon name="lock" class="!w-3 !h-3 ml-auto opacity-50"/></div>
    <nav aria-label="Main navigation" class="sidebar-links">
        <p class="nav-section-label">Workspace</p>
        <a href="{{ route('dashboard') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('dashboard')])><x-icon name="grid"/>Overview</a>
        @can('view-web-assets')
            <a href="{{ route('assets.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('assets.*')])><x-icon name="image"/>Asset library</a>
        @endcan
        @if(auth()->user()->isAccountManager())
            <a href="{{ route('approvals.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('approvals.*')])><x-icon name="review"/>Approval queue</a>
        @endif
        @can('view-reports')
            <a href="{{ route('reports.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('reports.*')])><x-icon name="chart"/>Reports</a>
        @endcan
        @if(auth()->user()->isInternal())
            <div class="nav-divider"></div><p class="nav-section-label">Organization</p>
            @can('manage-clients')
                <a href="{{ route('clients.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('clients.*')])><x-icon name="building"/>Clients</a>
                <a href="{{ route('brands.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('brands.*')])><x-icon name="brand"/>Brands</a>
            @endcan
            @can('manage-projects')
                <a href="{{ route('projects.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('projects.*')])><x-icon name="folder"/>Projects</a>
            @endcan
            @can('manage-tags')
                <a href="{{ route('tags.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('tags.*')])><x-icon name="tag"/>Tags</a>
            @endcan
        @endif
        @can('manage-users')
            <div class="nav-divider"></div><p class="nav-section-label">Administration</p>
            <a href="{{ route('users.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('users.*')])><x-icon name="users"/>People & access</a>
        @endcan
        @can('manage-tokens')
            <a href="{{ route('tokens.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('tokens.*')])><x-icon name="key"/>API access</a>
        @endcan
    </nav>
    <div class="sidebar-bottom">
        <div class="workspace-note">A clear home for every asset.<br>From first draft to final delivery.</div>
        <div class="sidebar-profile">
            <a href="{{ route('profile.edit') }}" class="avatar" aria-label="Edit profile">{{ strtoupper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</a>
            <a href="{{ route('profile.edit') }}" class="flex-1 min-w-0"><div class="sidebar-profile-name">{{ auth()->user()->name }}</div><div class="sidebar-profile-role">{{ auth()->user()->role->label() }}</div></a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-button" aria-label="Log out"><x-icon name="logout"/></button>
            </form>
        </div>
    </div>
</aside>
