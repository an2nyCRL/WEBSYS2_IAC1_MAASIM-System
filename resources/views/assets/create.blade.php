<x-app-layout>
    <x-page-heading title="Upload asset" description="Choose a project, add the file and its usage rights, then save a draft or send it for review." eyebrow="Asset library">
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
        <form method="POST" action="{{ route('assets.store') }}" enctype="multipart/form-data" x-data="{ reviewerReady: false }" @reviewer-selected="reviewerReady = $event.detail">
            @csrf
            <div class="form-grid">
                <div class="form-stack">
                    <section class="panel">
                        <div class="panel-heading"><h2>Project & asset details</h2><span class="form-help">* Required</span></div>
                        <div class="panel-body">@include('assets.partials.form')</div>
                    </section>
                    <section class="panel">
                        <div class="panel-heading"><h2>File & usage rights</h2><x-icon name="upload"/></div>
                        <div class="panel-body">@include('assets.partials.upload', ['asset' => null])</div>
                    </section>
                </div>
                <aside class="panel form-guide">
                    <div class="panel-heading"><h2>Before you upload</h2></div>
                    <div class="panel-body">
                        <ul class="guidance-list">
                            <li><x-icon name="folder"/><span><strong>Check the project</strong><br>The selected project decides who can access the file and which manager reviews it.</span></li>
                            <li><x-icon name="edit"/><span><strong>Save a draft</strong><br>Keep the file in the team's workspace while you make changes. Clients cannot see drafts.</span></li>
                            <li><x-icon name="review"/><span><strong>Submit when ready</strong><br>The project manager checks the file and usage rights. Clients get access after approval.</span></li>
                            <li><x-icon name="shield"/><span><strong>Set the usage terms</strong><br>Use the expiry date if the license or campaign has an end date.</span></li>
                        </ul>
                    </div>
                </aside>
            </div>
            <div class="form-actions form-actions-sticky">
                <a href="{{ route('assets.index') }}" class="btn btn-secondary">Cancel</a>
                <button class="btn btn-secondary" type="submit" name="submit_for_review" value="0">Save draft</button>
                <button class="btn btn-primary" type="submit" name="submit_for_review" value="1" :disabled="!reviewerReady"><x-icon name="upload"/>Upload & submit</button>
            </div>
        </form>
    @endif
</x-app-layout>
