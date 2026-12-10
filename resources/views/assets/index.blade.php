<x-app-layout>
    @php
        $isClient = auth()->user()->isClientRep();
        $statusLabels = ['available' => 'Ready to share', 'draft' => 'Draft', 'pending' => 'Awaiting approval', 'approved' => 'Latest version approved', 'rejected' => 'Changes requested', 'expired' => 'Expired', 'archived' => 'Archived'];
        $typeLabels = ['image' => 'Images', 'video' => 'Videos', 'document' => 'PDF documents', 'pdf' => 'PDF', 'png' => 'PNG', 'jpg' => 'JPG', 'jpeg' => 'JPEG', 'webp' => 'WEBP', 'gif' => 'GIF', 'mp4' => 'MP4', 'mov' => 'MOV'];
        $filterKeys = $isClient ? ['q', 'client_id', 'project_id', 'tag_id', 'type'] : ['q', 'client_id', 'brand_id', 'project_id', 'tag_id', 'status', 'type'];
        $activeFilters = collect(request()->only($filterKeys))->reject(fn ($value) => $value === null || $value === '');
        $moreFilterCount = $activeFilters->only(['client_id', 'brand_id', 'tag_id', 'type'])->count();
        $filterNames = [
            'q' => 'Search: '.request('q'),
            'client_id' => $clients->firstWhere('id', request('client_id'))?->name ?? 'Selected client',
            'brand_id' => $brands->firstWhere('id', request('brand_id'))?->name ?? 'Selected brand',
            'project_id' => $projects->firstWhere('id', request('project_id'))?->name ?? 'Selected project',
            'tag_id' => $tags->firstWhere('id', request('tag_id'))?->name ?? 'Selected tag',
            'status' => $statusLabels[is_string(request('status')) ? request('status') : ''] ?? 'Selected status',
            'type' => $typeLabels[request('type')] ?? 'Selected format',
        ];
    @endphp

    <x-page-heading title="Asset library" :description="$isClient ? 'Your approved files, ready to use. Open an asset to check its usage rights and download the current version.' : 'Find files across your projects. Check the latest version, review status, and usage rights in one place.'" eyebrow="Your workspace">
        @can('create', \App\Models\Asset::class)
            <a href="{{ route('assets.create', request()->only('project_id')) }}" class="btn btn-primary"><x-icon name="upload"/>Upload asset</a>
        @endcan
    </x-page-heading>

    <div x-data="assetLibrary">
        <form action="{{ route('assets.index') }}" method="GET" class="library-toolbar" role="search" aria-label="Search the asset library">
            <div class="filter-line">
                <div class="search-field">
                    <label for="asset-search" class="sr-only">Search assets by title or description</label>
                    <x-icon name="search"/>
                    <input id="asset-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search by asset title or description" maxlength="120">
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                @if($activeFilters->isNotEmpty())
                    <a href="{{ route('assets.index') }}" class="btn btn-secondary">Clear filters</a>
                @endif
            </div>
            <div class="filter-line">
                <div class="filter-select">
                    <label for="filter-project">Project</label>
                    <select name="project_id" id="filter-project">
                        <option value="">All projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                @unless($isClient)
                    <div class="filter-select">
                        <label for="filter-status">Status</label>
                        <select name="status" id="filter-status">
                            <option value="">All statuses</option>
                            @foreach($statusLabels as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                <div class="filter-select">
                    <label for="filter-sort">Sort by</label>
                    <select name="sort" id="filter-sort">
                        @foreach(['newest' => 'Recently updated', 'oldest' => 'Oldest update', 'title' => 'Title A to Z', 'title_desc' => 'Title Z to A'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <details class="disclosure" @if($moreFilterCount) open @endif>
                <summary class="disclosure-summary"><span>More filters @if($moreFilterCount)<span class="tag">{{ $moreFilterCount }} active</span>@endif</span><span class="form-help">{{ $isClient ? 'Client, tag & file type' : 'Client, brand, tag & file type' }}</span></summary>
                <div class="disclosure-body form-stack">
                    <div class="filter-line">
                        <div class="filter-select">
                            <label for="filter-client">Client</label>
                            <select name="client_id" id="filter-client">
                                <option value="">All clients</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected(request('client_id') == $client->id)>{{ $client->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @unless($isClient)
                            <div class="filter-select">
                                <label for="filter-brand">Brand</label>
                                <select name="brand_id" id="filter-brand">
                                    <option value="">All brands</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                        <div class="filter-select">
                            <label for="filter-tag">Tag</label>
                            <select name="tag_id" id="filter-tag">
                                <option value="">All tags</option>
                                @foreach($tags as $tag)
                                    <option value="{{ $tag->id }}" @selected(request('tag_id') == $tag->id)>{{ $tag->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-select">
                            <label for="filter-type">File type</label>
                            <select name="type" id="filter-type">
                                <option value="">All formats</option>
                                @foreach($typeLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-actions"><button type="submit" class="btn btn-secondary btn-sm">Apply filters</button></div>
                </div>
            </details>
        </form>

        @if($activeFilters->isNotEmpty())
            <div class="filter-summary" aria-label="Active filters">
                <span class="form-help">Filtered by</span>
                @foreach($activeFilters as $key => $value)
                    <a href="{{ route('assets.index', request()->except([$key, 'page'])) }}" class="filter-chip" aria-label="Remove filter: {{ $filterNames[$key] }}">
                        <span>{{ $filterNames[$key] }}</span><x-icon name="close"/>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="library-results section-heading">
            <div>
                <h2>{{ number_format($assets->total()) }} {{ \Illuminate\Support\Str::plural('asset', $assets->total()) }}</h2>
                <p>{{ $assets->count() ? 'Showing '.$assets->firstItem().'–'.$assets->lastItem() : 'No results to show' }}{{ $activeFilters->isNotEmpty() ? ' with your current filters' : '' }}</p>
            </div>
            <div class="view-switch" role="group" aria-label="Library view">
                <button type="button" @click="setView('grid')" :aria-pressed="view === 'grid'" :class="{ 'is-active': view === 'grid' }" aria-label="Grid view"><x-icon name="grid"/><span>Grid</span></button>
                <button type="button" @click="setView('list')" :aria-pressed="view === 'list'" :class="{ 'is-active': view === 'list' }" aria-label="List view"><x-icon name="menu"/><span>List</span></button>
            </div>
        </div>

        @if($assets->count())
            <div class="asset-grid" :class="{ 'is-list': view === 'list' }">
                @foreach($assets as $asset)
                    <x-asset-card :asset="$asset"/>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $assets->links() }}</div>
        @else
            <x-empty-state :title="$activeFilters->isNotEmpty() ? 'No matching assets' : 'No assets here yet'" :description="$activeFilters->isNotEmpty() ? 'Try a shorter search or remove a filter to see more files.' : (auth()->user()->isAccountManager() ? 'Assets appear here when designers upload to your assigned projects. Check Projects to see your assignments.' : ($isClient ? 'Your files will appear here after your project manager approves them. If you expected to see an asset, check your brand access with an administrator.' : 'Upload a file to one of your assigned projects to start the library.'))" icon="{{ $activeFilters->isNotEmpty() ? 'search' : 'image' }}">
                @if($activeFilters->isNotEmpty())
                    <a href="{{ route('assets.index') }}" class="btn btn-secondary">Clear filters</a>
                @else
                    @can('create', \App\Models\Asset::class)
                        <a href="{{ route('assets.create') }}" class="btn btn-primary">Upload your first asset</a>
                    @else
                        @can('manage-projects')
                            <a href="{{ route('projects.index') }}" class="btn btn-secondary">View projects</a>
                        @endcan
                    @endcan
                @endif
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
