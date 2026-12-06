<x-guest-layout>
    <div class="eyebrow mb-3">MAASIM workspace</div>
    <h1 class="auth-title">Sign in</h1>
    <p class="auth-description">Use your workspace email and password.</p>
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        <div class="form-field">
            <label class="form-label" for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="username" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div class="form-field" x-data="{ showPassword: false }">
            <label class="form-label" for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <button type="button" class="password-toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide password' : 'Show password'" aria-controls="password" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="checkbox-line"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Remember me</span></label>
            <a href="{{ route('password.request') }}" class="text-link">Forgot password?</a>
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>

    <div class="auth-divider"></div>
    <p class="auth-alternate">New to MAASIM? <a href="{{ route('register') }}">Create an account</a></p>
    <p class="auth-note">Your administrator manages your role and project or brand assignments.</p>
</x-guest-layout>
