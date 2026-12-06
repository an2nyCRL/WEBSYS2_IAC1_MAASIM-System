<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#15382e">
    <meta name="description" content="MAASIM media asset library and approval workspace.">
    <title>{{ config('app.name', 'MAASIM') }} · {{ request()->routeIs('login') ? 'Sign in' : (request()->routeIs('register') ? 'Create account' : 'Account access') }}</title>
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
<body>
    <a href="#account-form" class="skip-link">Skip to account form</a>
    <div class="auth-page">
        <aside class="auth-story">
            <a href="{{ url('/') }}" class="brand-lockup" aria-label="MAASIM home">
                <span class="brand-mark"><x-application-logo class="w-7 h-7" /></span>
                <span><span class="brand-word">MAASIM</span><span class="brand-subtitle block">Media workspace</span></span>
            </a>
            <div class="auth-story-content">
                <div class="eyebrow">Files, feedback, and approvals</div>
                <h2>Your team's<br><em>media library.</em></h2>
                <p>Designers upload to projects. Managers review each version. Clients find the files approved for their brands.</p>
                <div class="brand-proof" aria-hidden="true">
                    <div class="proof-sheet"><span>Working file</span><x-icon name="file" /><span>Upload · Review</span></div>
                    <div class="proof-sheet"><span>Approved file</span><x-icon name="check" /><span>Ready to share</span></div>
                </div>
            </div>
            <p class="auth-story-footer"><x-icon name="shield" />Access is based on your role and assignments.</p>
        </aside>
        <main class="auth-panel" id="account-form">
            <div class="auth-form-wrap">
                <div class="auth-mobile-brand">
                    <a href="{{ url('/') }}" class="brand-lockup" aria-label="MAASIM home">
                        <span class="brand-mark"><x-application-logo class="w-7 h-7" /></span>
                        <span><span class="brand-word">MAASIM</span><span class="brand-subtitle block">Media workspace</span></span>
                    </a>
                </div>
                <div class="guest-util-form">{{ $slot }}</div>
            </div>
        </main>
    </div>
</body>
</html>
