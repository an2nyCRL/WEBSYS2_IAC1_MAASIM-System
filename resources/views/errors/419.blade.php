<x-guest-layout>
    <div class="eyebrow mb-3">Error 419</div>
    <h1 class="auth-title">Your session expired</h1>
    <p class="auth-description">Open the workspace again before retrying that action. You may need to sign in again.</p>
    <div class="flex flex-wrap gap-3">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open workspace</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        @endauth
        <a href="{{ url('/') }}" class="btn btn-secondary">MAASIM home</a>
    </div>
</x-guest-layout>
