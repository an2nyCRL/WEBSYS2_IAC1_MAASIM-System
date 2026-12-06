<x-app-layout>
    <x-page-heading title="Session & account" description="Change your password, sign out other devices, and manage your account." eyebrow="Your account" />

    <div class="profile-grid">
        <div class="form-stack">
            <section class="panel"><div class="panel-body">@include('profile.partials.update-password-form')</div></section>
            <section class="panel"><div class="panel-body">@include('profile.partials.delete-user-form')</div></section>
        </div>
        <aside class="panel">
            <div class="panel-heading"><h2>Signed in as</h2><x-icon name="shield" /></div>
            <div class="panel-body form-stack">
                <div class="flex items-center gap-3">
                    <div class="avatar" aria-hidden="true">{{ strtoupper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}</div>
                    <div class="min-w-0">
                        <strong class="break-anywhere">{{ $user->name }}</strong>
                        <p class="form-help">{{ $user->role->label() }}</p>
                    </div>
                </div>
                <p class="form-help">Changing your password signs out your other sessions and revokes your API tokens.</p>
                <a href="{{ route('profile.edit') }}" class="btn btn-secondary"><x-icon name="user"/>Edit profile details</a>
                <a href="{{ route('settings.index') }}" class="btn btn-secondary"><x-icon name="settings"/>Display settings</a>
            </div>
        </aside>
    </div>
</x-app-layout>
