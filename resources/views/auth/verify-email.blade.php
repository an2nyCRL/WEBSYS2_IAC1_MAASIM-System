<x-guest-layout>
    <div class="eyebrow mb-3">Account verification</div>
    <h1 class="auth-title">Check your email</h1>
    <p class="auth-description">Open the verification link sent to {{ auth()->user()->email }}. You can request another email below.</p>

    @if(session('status') === 'verification-link-sent')
        <div class="notice" role="status"><x-icon name="check" /><p>A new verification link has been sent to your email address.</p></div>
    @endif

    @if($errors->has('email'))
        <div class="notice notice-error" role="alert"><x-icon name="info" /><p>{{ $errors->first('email') }}</p></div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary w-full">Resend verification email</button>
    </form>

    <div class="auth-divider"></div>
    <form method="POST" action="{{ route('logout') }}" class="text-center">
        @csrf
        <button type="submit" class="text-link">Sign out</button>
    </form>
</x-guest-layout>
