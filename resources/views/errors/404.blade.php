<x-guest-layout>
    <div class="eyebrow mb-3">Error 404</div>
    <h1 class="auth-title">Page not found</h1>
    <p class="auth-description">This link is unavailable. Open the workspace to find the page or asset you need.</p>
    <div class="flex flex-wrap gap-3">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open workspace</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        @endauth
        <a href="{{ url('/') }}" class="btn btn-secondary">MAASIM home</a>
    </div>
</x-guest-layout>
