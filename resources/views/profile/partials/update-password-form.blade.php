<section aria-labelledby="password-heading">
    <header>
        <h2 id="password-heading">Change password</h2>
        <p class="form-help mt-1">Use at least 8 characters. Changing your password signs out other sessions and revokes your API tokens.</p>
    </header>

    @if($errors->updatePassword->any())
        <div class="notice notice-error mt-4" role="alert" tabindex="-1" x-data x-init="$nextTick(() => $el.focus())">
            <x-icon name="info" />
            <div>
                <strong>Check your password details.</strong>
                <ul>
                    @foreach($errors->updatePassword->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="form-stack mt-6" x-data="{ showPassword: false }">
        @csrf
        @method('PUT')
        <div class="form-field" x-data="{ showCurrent: false }">
            <label for="update_password_current_password" class="form-label">Current password</label>
            <div class="password-field">
                <input id="update_password_current_password" name="current_password" type="password" :type="showCurrent ? 'text' : 'password'" required autocomplete="current-password" @if($errors->updatePassword->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif>
                <button type="button" class="password-toggle" @click="showCurrent = !showCurrent" :aria-pressed="showCurrent" :aria-label="showCurrent ? 'Hide current password' : 'Show current password'" aria-controls="update_password_current_password" x-text="showCurrent ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error id="current-password-error" :messages="$errors->updatePassword->get('current_password')" />
        </div>
        <div class="form-field">
            <label for="update_password_password" class="form-label">New password</label>
            <div class="password-field">
                <input id="update_password_password" name="password" type="password" :type="showPassword ? 'text' : 'password'" required minlength="8" autocomplete="new-password" @if($errors->updatePassword->has('password')) aria-invalid="true" aria-describedby="new-password-error" @endif>
                <button type="button" class="password-toggle" @click="showPassword = !showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide new passwords' : 'Show new passwords'" aria-controls="update_password_password update_password_password_confirmation" x-text="showPassword ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error id="new-password-error" :messages="$errors->updatePassword->get('password')" />
        </div>
        <div class="form-field">
            <label for="update_password_password_confirmation" class="form-label">Confirm new password</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" :type="showPassword ? 'text' : 'password'" required minlength="8" autocomplete="new-password" @if($errors->updatePassword->has('password_confirmation')) aria-invalid="true" aria-describedby="new-password-confirmation-error" @endif>
            <x-input-error id="new-password-confirmation-error" :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn btn-primary">Update password</button>
            @if(session('status') === 'password-updated')
                <p class="form-help" role="status">Password updated.</p>
            @endif
        </div>
    </form>
</section>
