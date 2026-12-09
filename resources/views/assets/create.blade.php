<x-app-layout>
    @php
        $selectedProjectId = old('project_id', request('project_id', $projects->count() === 1 ? $projects->first()->id : null));
        $reviewer = $projects->firstWhere('id', $selectedProjectId)?->accountManager;
        $reviewerReady = $reviewer?->is_active && $reviewer?->isAccountManager();
    @endphp
    <x-page-heading title="Upload asset" description="Choose a project, add your file, and send it for approval." eyebrow="Asset library">
        <a href="{{ route('assets.index') }}" class="btn btn-secondary">Back to library</a>
    </x-page-heading>

    @if($projects->isEmpty())
        <x-empty-state title="You need a project first" description="An administrator needs to assign you to a project before you can upload. Your project also identifies the account manager who reviews your work." icon="folder">
            @can('manage-projects')
                <a href="{{ route('projects.index') }}" class="btn btn-secondary">Check my projects</a>
            @else
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Back to overview</a>
            @endcan
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('assets.store') }}" enctype="multipart/form-data" x-data="{ reviewerReady: @js($reviewerReady) }" @reviewer-selected="reviewerReady = $event.detail">
            @csrf
            <div class="form-grid">
                <div class="form-stack">
                    <section class="panel">
                        <div class="panel-heading"><h2>Where does this belong?</h2><span class="form-help">* Required</span></div>
                        <div class="panel-body">@include('assets.partials.form')</div>
                    </section>
                    <section class="panel">
                        <div class="panel-heading"><h2>File & usage rights</h2><x-icon name="upload"/></div>
                        <div class="panel-body">@include('assets.partials.upload', ['asset' => null])</div>
                    </section>
                </div>
                <aside class="panel form-guide">
                    <div class="panel-heading"><h2>What happens next?</h2></div>
                    <div class="panel-body">
                        <ul class="guidance-list">
                            <li><x-icon name="review"/><span><strong>Your manager reviews it.</strong><br>Submitting puts the file in their approval queue.</span></li>
                            <li><x-icon name="download"/><span><strong>Clients get the approved file.</strong><br>Drafts and unapproved versions stay private to your team.</span></li>
                        </ul>
                        <p class="form-help mt-5">Not ready? Choose <strong>Save draft</strong> and finish it later.</p>
                    </div>
                </aside>
            </div>
            <div class="form-actions form-actions-sticky">
                <button class="btn btn-primary" type="submit" name="submit_for_review" value="{{ $reviewerReady ? '1' : '0' }}" :value="reviewerReady ? '1' : '0'"><x-icon name="upload"/><span x-text="reviewerReady ? 'Upload & submit' : 'Save draft'">{{ $reviewerReady ? 'Upload & submit' : 'Save draft' }}</span></button>
                <button class="btn btn-secondary" type="submit" name="submit_for_review" value="0" x-show="reviewerReady" :disabled="!reviewerReady" @disabled(!$reviewerReady) x-cloak>Save draft</button>
                <a href="{{ route('assets.index') }}" class="text-link">Cancel</a>
            </div>
        </form>
    @endif
</x-app-layout>
