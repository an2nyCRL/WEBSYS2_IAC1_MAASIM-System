<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#15382e">
    <meta name="description" content="MAASIM organizes client media, version reviews, and approved asset delivery.">
    <title>MAASIM · Media workspace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to content</a>
    <nav class="landing-nav" aria-label="Main navigation">
        <a href="{{ url('/') }}" class="brand-lockup" aria-label="MAASIM home">
            <span class="brand-mark"><x-application-logo class="w-7 h-7" /></span>
            <span><span class="brand-word">MAASIM</span><span class="brand-subtitle block">Media workspace</span></span>
        </a>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">{{ auth()->check() ? 'Open workspace' : 'Sign in' }}</a>
    </nav>
    <main class="landing-main" id="main-content">
        <section class="landing-hero">
            <div>
                <div class="eyebrow">For agency teams and their clients</div>
                <h1>One library.<br><em>Every approved file.</em></h1>
                <p>Upload media to the right project, review each version, and share approved assets with the people who need them.</p>
                <div class="flex flex-wrap gap-3 mt-8">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">{{ auth()->check() ? 'Open workspace' : 'Sign in to MAASIM' }}</a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-secondary">Create account</a>
                    @endguest
                </div>
                @guest
                    <p class="form-help mt-4">New accounts need an administrator to assign a role and workspace access.</p>
                @endguest
            </div>
            <div class="landing-art">
                <div class="eyebrow">A file's path through MAASIM</div>
                <div class="brand-proof" aria-hidden="true">
                    <div class="proof-sheet"><span>Working file</span><x-icon name="file" /><span>Upload · Review</span></div>
                    <div class="proof-sheet"><span>Approved file</span><x-icon name="check" /><span>Ready to share</span></div>
                </div>
                <p>The approved version stays available while your team reviews a replacement.</p>
            </div>
        </section>
        <section class="landing-features" aria-label="How the workspace helps">
            <article>
                <x-icon name="folder" />
                <h2>Find the right collection</h2>
                <p>Browse by client, brand, and project. Search titles and use tags to narrow the library.</p>
            </article>
            <article>
                <x-icon name="review" />
                <h2>Review with context</h2>
                <p>See the assigned manager, version history, and feedback before submitting or approving a file.</p>
            </article>
            <article>
                <x-icon name="shield" />
                <h2>Share approved work</h2>
                <p>Client access follows brand assignments. Integrations use scoped tokens, and expired files stay unavailable.</p>
            </article>
        </section>
    </main>
    <footer class="landing-footer">MAASIM · Media Asset Approval, Storage & Integration Manager · WEBSYS2 IAC1</footer>
</body>
</html>
