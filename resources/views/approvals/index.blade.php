<x-app-layout>
    <x-page-heading title="Approvals" description="Review the latest submissions from your assigned projects. Check the file and usage rights before making a decision." eyebrow="Review queue">
        <a href="{{ route('assets.index', ['status' => 'pending']) }}" class="btn btn-secondary"><x-icon name="image"/>View in library</a>
    </x-page-heading>

    <div class="section-heading">
        <div><h2>{{ number_format($versions->total()) }} waiting for review</h2><p>Oldest submissions first · Latest versions only</p></div>
    </div>

    @if($versions->count())
        <div class="review-queue">
            @foreach($versions as $version)
                <article class="review-card">
                    <div class="review-card-type"><x-icon :name="$version->file_type === 'image' ? 'image' : ($version->file_type === 'video' ? 'video' : 'file')"/><span>{{ strtoupper(pathinfo($version->original_name, PATHINFO_EXTENSION)) }}</span></div>
                    <div class="review-card-body">
                        <div class="flex flex-wrap items-center gap-3"><x-status-badge status="pending"/><span class="form-help">Version {{ $version->version }}</span></div>
                        <h3><a href="{{ route('assets.show', $version->asset) }}#review">{{ $version->asset->title }}</a></h3>
                        <p class="review-card-context">{{ $version->asset->client?->name }} / {{ $version->asset->project?->brand?->name }} / {{ $version->asset->project?->name }}</p>
                        <div class="review-card-meta">
                            <span>{{ $version->uploader?->name ?? 'Team member' }}</span>
                            <time datetime="{{ $version->created_at?->toIso8601String() }}" title="{{ $version->created_at?->format('M j, Y · g:i A') }}">Uploaded {{ $version->created_at?->diffForHumans() }}</time>
                            <span>{{ number_format($version->file_size / 1024 / 1024, 2) }} MiB</span>
                        </div>
                        @if(auth()->user()->isAdmin())
                            <p class="form-help">Reviewer: {{ $version->asset->project?->accountManager?->name ?? 'No manager assigned' }}</p>
                        @endif
                    </div>
                    <a href="{{ route('assets.show', $version->asset) }}#review" class="btn btn-primary">{{ auth()->user()->can('review', $version->asset) ? 'Review asset' : 'View submission' }}</a>
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $versions->links() }}</div>
    @else
        <x-empty-state title="Your review queue is clear" description="New submissions will appear here when a designer sends a version for review in one of your assigned projects." icon="check">
            <a href="{{ route('projects.index') }}" class="btn btn-secondary">View assigned projects</a>
        </x-empty-state>
    @endif
</x-app-layout>
