<x-guest-layout>
    <div class="eyebrow mb-3">Account recovery</div>
    <h1 class="auth-title">Reset your password</h1>
    <p class="auth-description">Enter your account email to request a password reset link.</p>
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <div class="form-field">
            <label class="form-label" for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <button type="submit" class="btn btn-primary">Send reset link</button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-alternate"><a href="{{ route('login') }}">Back to sign in</a></p>
    <p class="auth-note">If you cannot access your email, contact your administrator.</p>
</x-guest-layout>
