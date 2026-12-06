<x-guest-layout>
    <div class="eyebrow mb-3">Error 429</div>
    <h1 class="auth-title">Please wait a moment</h1>
    <p class="auth-description">There have been too many requests. Wait briefly before trying again.</p>
    <div class="flex flex-wrap gap-3">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open workspace</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        @endauth
        <a href="{{ url('/') }}" class="btn btn-secondary">MAASIM home</a>
    </div>
</x-guest-layout>
