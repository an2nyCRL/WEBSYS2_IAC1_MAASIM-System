<x-guest-layout>
    <div class="eyebrow mb-3">Error 403</div>
    <h1 class="auth-title">Access restricted</h1>
    <p class="auth-description">Your role or assignments do not allow access to this page. Ask an administrator to check your access if you need it.</p>
    <div class="flex flex-wrap gap-3">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open workspace</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        @endauth
        <a href="{{ url('/') }}" class="btn btn-secondary">MAASIM home</a>
    </div>
</x-guest-layout>
