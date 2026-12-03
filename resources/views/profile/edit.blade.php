<x-app-layout>
    <x-page-heading title="Account settings" description="Update your details and manage your sign-in." eyebrow="Your profile" />

    <div class="profile-grid">
        <div class="form-stack">
            <section class="panel"><div class="panel-body">@include('profile.partials.update-profile-information-form')</div></section>
            <section class="panel"><div class="panel-body">@include('profile.partials.update-password-form')</div></section>
            <section class="panel"><div class="panel-body">@include('profile.partials.delete-user-form')</div></section>
        </div>
        <aside class="panel">
            <div class="panel-heading"><h2>Workspace access</h2><x-icon name="shield" /></div>
            <div class="panel-body form-stack">
                <div class="flex items-center gap-3">
                    <div class="avatar">{{ strtoupper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}</div>
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <p class="form-help">{{ $user->role->label() }}</p>
                    </div>
                </div>
                @if($user->isPending())
                    <p class="form-help">Your account is waiting for a role. An administrator needs to assign access before you can use the workspace.</p>
                @else
                    <p class="form-help">Your role and assignments are managed by an administrator. Contact them if a project or brand you need is missing.</p>
                @endif
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Back to overview</a>
            </div>
        </aside>
    </div>
</x-app-layout>
