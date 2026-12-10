<section aria-labelledby="profile-details-heading">
    <header>
        <h2 id="profile-details-heading">Profile details</h2>
        <p class="form-help mt-1">Use the name and email your team knows you by.</p>
    </header>

    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="POST" action="{{ route('profile.update') }}" class="form-stack mt-6">
        @csrf
        @method('PATCH')
        <div class="form-field">
            <label for="name" class="form-label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" @if($errors->has('name')) aria-invalid="true" aria-describedby="profile-name-error" @endif>
            <x-input-error id="profile-name-error" :messages="$errors->get('name')" />
        </div>
        <div class="form-field">
            <label for="email" class="form-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="username" @if($errors->has('email')) aria-invalid="true" aria-describedby="profile-email-error" @endif>
            <x-input-error id="profile-email-error" :messages="$errors->get('email')" />

            @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                <div class="notice notice-warning">
                    <x-icon name="info" />
                    <div>
                        <p>Your email address is not verified.</p>
                        <button type="submit" form="send-verification" class="text-link">Resend verification email</button>
                    </div>
                </div>
                @if(session('status') === 'verification-link-sent')
                    <p class="form-help" role="status">A new verification link has been sent to your email address.</p>
                @endif
            @endif
        </div>
        <div class="form-field">
            <label for="profile_current_password" class="form-label">Current password</label>
            <input id="profile_current_password" name="current_password" type="password" autocomplete="current-password" aria-describedby="profile-password-help{{ $errors->has('current_password') ? ' profile-password-error' : '' }}" @if($errors->has('current_password')) aria-invalid="true" @endif>
            <p id="profile-password-help" class="form-help">Required only when changing your email. An email change signs out your other devices and revokes integration tokens.</p>
            <x-input-error id="profile-password-error" :messages="$errors->get('current_password')" />
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn btn-primary">Save details</button>
            @if(session('status') === 'profile-updated')
                <p class="form-help" role="status">Profile details saved.</p>
            @endif
        </div>
    </form>
</section>
