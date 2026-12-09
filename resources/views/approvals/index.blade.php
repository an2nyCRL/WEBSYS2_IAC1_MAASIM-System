<x-app-layout>
    <x-page-heading title="Approvals" description="Open a submission, check the file and usage rights, then approve it or request changes." eyebrow="Review queue">
        <a href="{{ route('assets.index', ['status' => 'pending']) }}" class="btn btn-secondary"><x-icon name="image"/>View in library</a>
    </x-page-heading>

    <form action="{{ route('approvals.index') }}" method="GET" class="library-toolbar" role="search" aria-label="Search approval requests">
        <div class="filter-line">
            <div class="search-field">
                <label for="approval-search" class="sr-only">Search by asset or project name</label>
                <x-icon name="search"/>
                <input id="approval-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Find an asset or project to review">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            @if(request()->filled('q'))<a href="{{ route('approvals.index') }}" class="btn btn-secondary">Clear search</a>@endif
        </div>
    </form>

    <div class="section-heading">
        <div><h2>{{ number_format($versions->total()) }} {{ request()->filled('q') ? 'matching submissions' : 'awaiting approval' }}</h2><p>Oldest submissions first · Latest versions only</p></div>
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
        <x-empty-state :title="request()->filled('q') ? 'No matching submissions' : 'Your review queue is clear'" :description="request()->filled('q') ? 'Try the asset title or project name, or clear the search to see the full queue.' : 'New submissions appear here when a designer sends a version for approval in one of your assigned projects.'" :icon="request()->filled('q') ? 'search' : 'check'">
            @if(request()->filled('q'))
                <a href="{{ route('approvals.index') }}" class="btn btn-secondary">Clear search</a>
            @else
                <a href="{{ route('projects.index') }}" class="btn btn-secondary">View assigned projects</a>
            @endif
        </x-empty-state>
    @endif
</x-app-layout>
