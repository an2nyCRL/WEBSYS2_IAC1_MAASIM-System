<x-guest-layout>
    <div class="eyebrow mb-3">Account security</div>
    <h1 class="auth-title">Confirm your password</h1>
    <p class="auth-description">Enter your current password to continue.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
        @csrf
        <div class="form-field" x-data="{ showPassword: false }">
            <label for="password" class="form-label">Password</label>
            <div class="password-field">
                <input id="password" type="password" :type="showPassword ? 'text' : 'password'" name="password" required autofocus autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <button type="button" class="password-toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide password' : 'Show password'" aria-controls="password" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <button type="submit" class="btn btn-primary">Confirm password</button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-alternate"><a href="{{ route('dashboard') }}">Back to workspace</a></p>
</x-guest-layout>
