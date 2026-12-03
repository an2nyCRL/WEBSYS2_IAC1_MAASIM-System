<x-app-layout>
    @php($draft = $asset->latestVersion?->status?->value === 'draft' ? $asset->latestVersion : null)
    <x-page-heading :title="$draft ? 'Edit draft' : 'Edit asset details'" :description="$asset->title" eyebrow="Asset library">
        <a href="{{ route('assets.show', $asset) }}" class="btn btn-secondary">Back to asset</a>
    </x-page-heading>
    <form method="POST" action="{{ route('assets.update', $asset) }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="form-grid">
            <div class="form-stack">
                <section class="panel">
                    <div class="panel-heading"><h2>Asset details</h2><span class="form-help">* Required</span></div>
                    <div class="panel-body">@include('assets.partials.form')</div>
                </section>
                @if($draft)
                    <section class="panel">
                        <div class="panel-heading"><h2>Draft file & usage rights</h2><x-status-badge status="draft"/></div>
                        <div class="panel-body">
                            <input type="hidden" name="draft_version_id" value="{{ $draft->id }}">
                            @include('assets.partials.upload', ['asset' => $asset, 'fileInputId' => 'replacement-file', 'requiredFile' => false, 'usageVersion' => $draft])
                        </div>
                    </section>
                @endif
            </div>
            <aside class="panel form-guide">
                <div class="panel-heading"><h2>{{ $draft ? 'Your draft stays private' : 'Updating this asset' }}</h2></div>
                <div class="panel-body">
                    <p class="form-help">{{ $draft ? 'Saving these changes does not send the file for approval. When the draft is ready, submit it from the asset page.' : 'These changes update the title, description, and tags. Upload a new version from the asset page to change the file or its usage rights.' }}</p>
                </div>
            </aside>
        </div>
        <div class="form-actions form-actions-sticky">
            <a href="{{ route('assets.show', $asset) }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check"/>Save changes</button>
        </div>
    </form>
</x-app-layout>
