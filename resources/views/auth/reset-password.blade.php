<x-guest-layout>
    <div class="eyebrow mb-3">Account recovery</div>
    <h1 class="auth-title">Choose a new password</h1>
    <p class="auth-description">Use at least 8 characters. After resetting, sign in with your new password.</p>

    <form method="POST" action="{{ route('password.store') }}" class="auth-form" x-data="{ showPassword: false }">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="form-field">
            <label for="email" class="form-label">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div class="form-field">
            <label for="password" class="form-label">New password</label>
            <div class="password-field">
                <input id="password" type="password" :type="showPassword ? 'text' : 'password'" name="password" required minlength="8" autocomplete="new-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <button type="button" class="password-toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide passwords' : 'Show passwords'" aria-controls="password password_confirmation" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div class="form-field">
            <label for="password_confirmation" class="form-label">Confirm new password</label>
            <input id="password_confirmation" type="password" :type="showPassword ? 'text' : 'password'" name="password_confirmation" required minlength="8" autocomplete="new-password" @if($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
            <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>
        <button type="submit" class="btn btn-primary">Reset password</button>
    </form>
</x-guest-layout>
