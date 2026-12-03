@php
    $routeSection = explode('.', request()->route()?->getName() ?? 'dashboard')[0];
    $pageLabel = match ($routeSection) {
        'dashboard' => 'Overview',
        'assets' => 'Asset library',
        'approvals' => 'Approval queue',
        'users' => 'People & access',
        'tokens' => 'API access',
        'profile' => 'Your profile',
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
                <span class="private-label"><x-icon name="lock"/>Private workspace</span>
                <a href="{{ route('profile.edit') }}" class="avatar" aria-label="Your profile">{{ strtoupper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</a>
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
