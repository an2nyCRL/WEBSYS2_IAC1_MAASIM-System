@unless($canDeleteAccount)
    <section aria-labelledby="deactivation-heading">
        <h2 id="deactivation-heading">Account deactivation</h2>
        <p class="form-help mt-2">Your account has agency responsibilities or asset history. Ask an administrator to deactivate it while keeping those records.</p>
    </section>
@else
    <section class="form-stack" aria-labelledby="delete-account-heading">
        <header>
            <h2 id="delete-account-heading">Delete account</h2>
            <p class="form-help mt-1">This permanently removes your sign-in and API tokens. Agency assets and their history are retained.</p>
        </header>
        <div>
            <button type="button" class="btn btn-danger" x-data @click="$dispatch('open-modal', 'confirm-user-deletion')">Delete account</button>
        </div>

        <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" maxWidth="md" focusable>
            <form method="POST" action="{{ route('profile.destroy') }}" class="panel-body form-stack" role="dialog" aria-modal="true" aria-labelledby="delete-confirmation-heading">
                @csrf
                @method('DELETE')
                <div>
                    <h2 id="delete-confirmation-heading">Delete your account?</h2>
                    <p class="form-help mt-2">Enter your current password to confirm. You will lose sign-in access and your API tokens. This cannot be undone.</p>
                </div>
                <div class="form-field">
                    <label for="delete-account-password" class="form-label">Current password</label>
                    <input id="delete-account-password" name="password" type="password" required autocomplete="current-password" @if($errors->userDeletion->has('password')) aria-invalid="true" aria-describedby="delete-password-error" @endif>
                    <x-input-error id="delete-password-error" :messages="$errors->userDeletion->get('password')" />
                </div>
                <div class="flex flex-wrap justify-end gap-3">
                    <button type="button" class="btn btn-secondary" @click="$dispatch('close')">Keep account</button>
                    <button type="submit" class="btn btn-danger">Delete account</button>
                </div>
            </form>
        </x-modal>
    </section>
@endunless
