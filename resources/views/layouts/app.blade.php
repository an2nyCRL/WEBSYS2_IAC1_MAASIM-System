@php
    $routeSection = explode('.', request()->route()?->getName() ?? 'dashboard')[0];
    $pageLabel = match ($routeSection) {
        'dashboard' => 'Overview',
        'assets' => 'Asset library',
        'approvals' => 'Approval queue',
        'users' => 'People & access',
        'tokens' => 'API access',
        'profile' => 'Your profile',
        'settings' => 'Settings',
        'account' => 'Session & account',
        default => ucfirst($routeSection),
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#15382e">
    <meta name="description" content="MAASIM private media asset workspace.">
    <title>{{ $pageLabel }} · {{ config('app.name', 'MAASIM') }}</title>
    <script>
        (function () {
            try {
                var p = JSON.parse(localStorage.getItem('maasim.prefs') || '{}');
                var d = document.documentElement;
                var t = p.theme === 'system' ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : p.theme;
                if (t === 'dark') d.setAttribute('data-theme', 'dark');
                if (p.contrast === 'more') d.setAttribute('data-contrast', 'more');
                if (p.motion === 'reduce') d.setAttribute('data-motion', 'reduce');
                if (p.textSize === 'large' || p.textSize === 'larger') d.setAttribute('data-text', p.textSize);
                if (p.density === 'compact') d.setAttribute('data-density', 'compact');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="workspace" @resize.window="resize()" @keydown.escape.window="closeNavigation()" @keydown.window="trapNavigation($event)">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div x-show="navOpen && isMobile" x-cloak @click="closeNavigation()" class="sidebar-backdrop" aria-hidden="true"></div>
    @include('layouts.navigation')
    <div class="app-main" :inert="isMobile && navOpen">
        <header class="topbar">
            <div class="flex items-center gap-3">
                <button type="button" x-ref="menuToggle" class="mobile-menu-button" @click="openNavigation()" :aria-expanded="navOpen" aria-controls="workspace-navigation" aria-label="Open navigation">
                    <x-icon name="menu"/>
                </button>
                <div class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="breadcrumb-parent">Workspace</a>
                    <x-icon name="chevron" class="breadcrumb-divider"/>
                    <strong>{{ $pageLabel }}</strong>
                </div>
            </div>
            <div class="topbar-actions">
                @can('view-web-assets')
                    <form action="{{ route('assets.index') }}" method="GET" role="search" class="topbar-search">
                        <x-icon name="search"/>
                        <label for="workspace-search" class="sr-only">Find an asset</label>
                        <input id="workspace-search" type="search" name="q" maxlength="120" placeholder="Find an asset…" aria-label="Find an asset">
                    </form>
                @endcan
                <a class="workspace-help-link" href="{{ route('dashboard') }}#workspace-help" aria-label="Quick guide"><x-icon name="info"/><span>Quick guide</span></a>
                <div class="account-menu" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                    <button type="button" class="account-menu-button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" aria-controls="account-menu-panel">
                        <span class="avatar" aria-hidden="true">{{ strtoupper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</span>
                        <span class="account-menu-name">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                        <x-icon name="chevron" class="account-menu-caret"/>
                        <span class="sr-only">Account menu</span>
                    </button>
                    <div id="account-menu-panel" class="account-menu-panel" x-show="open" x-cloak x-transition.opacity.duration.100ms>
                        <div class="account-menu-header">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->role->label() }}</span>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="account-menu-item" @if(request()->routeIs('profile.*')) aria-current="page" @endif><x-icon name="user"/>Profile</a>
                        <a href="{{ route('settings.index') }}" class="account-menu-item" @if(request()->routeIs('settings.*')) aria-current="page" @endif><x-icon name="settings"/>Settings</a>
                        <a href="{{ route('account.edit') }}" class="account-menu-item" @if(request()->routeIs('account.*')) aria-current="page" @endif><x-icon name="shield"/>Session &amp; account</a>
                        <div class="account-menu-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="account-menu-item"><x-icon name="logout"/>Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="content" id="main-content" tabindex="-1">
            @isset($header)<div class="mb-6">{{ $header }}</div>@endisset
            <x-flash-messages/>
            {{ $slot }}
            <footer class="content-footer">
                <span>MAASIM · Media asset workspace</span>
                <span>{{ auth()->user()->role->label() }}</span>
            </footer>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
