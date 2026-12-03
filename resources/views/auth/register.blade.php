<x-guest-layout>
    <div class="eyebrow mb-3">Join the workspace</div>
    <h1 class="auth-title">Create account</h1>
    <p class="auth-description">Your account starts as pending. An administrator will assign your role and access.</p>

    <form method="POST" action="{{ route('register') }}" class="auth-form" x-data="{ showPassword: false }">
        @csrf
        <div class="form-field">
            <label for="name" class="form-label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autofocus autocomplete="name" placeholder="Your full name" @if($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>
        <div class="form-field">
            <label for="email" class="form-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" placeholder="you@example.com" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div class="form-field">
            <label for="password" class="form-label">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" :type="showPassword ? 'text' : 'password'" required minlength="8" autocomplete="new-password" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif>
                <button type="button" class="password-toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide passwords' : 'Show passwords'" aria-controls="password password_confirmation" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
            </div>
            <p class="form-help" id="password-help">Use at least 8 characters.</p>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div class="form-field">
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" :type="showPassword ? 'text' : 'password'" required minlength="8" autocomplete="new-password" @if($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
            <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>
        <button type="submit" class="btn btn-primary">Create account</button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-alternate">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</x-guest-layout>
