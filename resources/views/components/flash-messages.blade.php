@if(session('success'))
    <div role="status" class="notice" x-data="{ visible: true }" x-show="visible">
        <x-icon name="check"/>
        <p>{{ session('success') }}</p>
        <button type="button" class="notice-dismiss" @click="visible = false" aria-label="Dismiss message"><x-icon name="close"/></button>
    </div>
@endif
@if(session('status'))
    <div role="status" class="notice">
        <x-icon name="check"/>
        <p>{{ match(session('status')) { 'profile-updated' => 'Your profile has been updated.', 'password-updated' => 'Your password has been updated.', 'verification-link-sent' => 'A new verification link has been sent to your email address.', default => session('status') } }}</p>
    </div>
@endif
@if($errors->any())
    <div role="alert" class="notice notice-error" id="form-errors" tabindex="-1" x-data x-init="$el.focus()">
        <x-icon name="info"/>
        <div>
            <strong>Check these details and try again.</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    </div>
@endif
