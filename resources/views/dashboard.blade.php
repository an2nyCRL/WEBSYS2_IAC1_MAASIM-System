<x-app-layout>
    @php($viewer = auth()->user())
    <x-page-heading :title="'Hi, '.\Illuminate\Support\Str::before($viewer->name, ' ').'.'" :description="$viewer->isClientRep() ? 'Find approved files for your brands, ready to use within their usage dates.' : 'Your projects, recent files, and the work that needs attention.'" eyebrow="Overview">
    </x-page-heading>

    @if($viewer->isPending())
        <div class="notice notice-warning"><x-icon name="clock"/><div><strong>Your account is waiting for access.</strong><p>An administrator needs to assign your role and the projects or brands you work with.</p></div></div>
        <section class="panel">
            <div class="panel-heading"><h2>What happens next</h2><x-icon name="users"/></div>
            <div class="panel-body form-stack">
                <p>Give your administrator the email address you registered with: <strong class="break-anywhere">{{ $viewer->email }}</strong>.</p>
                <p class="form-help">Once access is assigned, sign in again to open your workspace. You can check your name and change your password while you wait.</p>
                <div><a href="{{ route('profile.edit') }}" class="btn btn-primary">Complete your profile</a></div>
            </div>
        </section>
    @else
            <section class="next-action">
                <span class="eyebrow">Next up</span>
                @if($viewer->isClientRep())
                    <h2>Find the file you need.</h2>
                    <p>Your library contains current approved files. Open an asset to check its usage rights and download the version your team has shared.</p>
                    <a href="{{ route('assets.index') }}" class="btn btn-accent">Browse approved files</a>
                @elseif($viewer->can('manage-clients'))
                    <h2>{{ $stats['pending'] ? $stats['pending'].' '.\Illuminate\Support\Str::plural('version', $stats['pending']).' waiting for review.' : 'Your review queue is clear.' }}</h2>
                    @if($viewer->isAdmin())
                        <p>See which projects have submissions waiting. The assigned account manager reviews each file; you can update reviewer assignments in Projects.</p>
                    @else
                        <p>Review the file and usage rights, then approve it or send it back with a note. Your decision applies to the version shown.</p>
                    @endif
                    <a href="{{ route('approvals.index') }}" class="btn btn-accent">Open approval queue</a>
                @elseif(($stats['rejected'] ?? 0) > 0)
                    <h2>Changes requested in your projects.</h2>
                    <p>Open an asset to read the feedback and see its owner. You can upload a revised file for work you own; the approved version stays available during review.</p>
                    <a href="{{ route('assets.index', ['status' => 'rejected']) }}" class="btn btn-accent">View requested changes</a>
                @elseif(($stats['draft'] ?? 0) > 0)
                    <h2>Drafts in your projects.</h2>
                    <p>There are {{ $stats['draft'] }} {{ \Illuminate\Support\Str::plural('draft', $stats['draft']) }} in your projects. Open a file to see its owner, usage rights, and progress. You can edit and submit drafts you own.</p>
                    <a href="{{ route('assets.index', ['status' => 'draft']) }}" class="btn btn-accent">View drafts</a>
                @else
                    <h2>Ready for your next upload.</h2>
                    <p>Choose a project, add your file, and check who will review it. You can save a draft while you finish the details.</p>
                    <a href="{{ route('assets.create') }}" class="btn btn-accent">Upload an asset</a>
                @endif
            </section>

        <div class="stats-grid">
            @if($viewer->isClientRep())
                <x-stat-card label="Available assets" :value="$stats['approved']" hint="Approved files ready to download" icon="image" :href="route('assets.index')"/>
                <x-stat-card label="Assigned brands" :value="$stats['brands']" hint="Brands shared with your account" icon="brand"/>
                <x-stat-card label="Available projects" :value="$stats['projects']" hint="Projects with approved files" icon="folder"/>
                <x-stat-card label="Your downloads" :value="$stats['downloads']" hint="Files you have downloaded" icon="download"/>
            @else
                <x-stat-card label="Total assets" :value="$stats['total']" hint="Across your accessible projects" icon="folder" :href="route('assets.index')"/>
                <x-stat-card label="Ready to share" :value="$stats['approved']" hint="Approved and within usage dates" icon="check" :href="route('assets.index', ['status' => 'available'])"/>
                <x-stat-card label="Awaiting approval" :value="$stats['pending']" hint="Latest versions waiting for review" icon="review" :href="$viewer->can('manage-clients') ? route('approvals.index') : route('assets.index', ['status' => 'pending'])" class="is-highlight"/>
                <x-stat-card label="Usage expired" :value="$stats['expired']" hint="Published files needing renewal" icon="clock" :href="route('assets.index', ['status' => 'expired'])"/>
            @endif
        </div>

        <div class="workspace-overview workspace-projects">
            <section class="panel" id="workspace-access">
                <div class="panel-heading">
                    <div><h2>{{ $viewer->isClientRep() ? 'Your brands' : 'Your projects' }}</h2><p class="form-help">{{ $viewer->isClientRep() ? 'Files are organized under these client brands.' : $assignedProjectCount.' projects available to your account' }}</p></div>
                    <x-icon name="folder"/>
                </div>
                <div class="assignment-list">
                    @if($viewer->isClientRep())
                        @forelse($assignedBrands as $brand)
                            <div class="assignment-row"><div><strong>{{ $brand->name }}</strong><p>{{ $brand->client?->name }}</p></div><span class="tag">Brand access</span></div>
                        @empty
                            <div class="panel-body"><p class="form-help">No brands assigned yet. Ask your administrator to add your brand access under People & access.</p></div>
                        @endforelse
                    @else
                        @forelse($assignedProjects->take(4) as $project)
                            <x-workspace-project :project="$project"/>
                        @empty
                            <div class="panel-body"><p class="form-help">{{ $viewer->isAdmin() ? 'No projects yet. Create a client and brand, then add a project and assign its team.' : 'No projects assigned yet. Ask an administrator to assign your account to a project before uploading or reviewing files.' }}</p></div>
                        @endforelse
                        @if($assignedProjects->count() > 4)
                            <details class="disclosure assignment-more">
                                <summary class="disclosure-summary">Show {{ $assignedProjects->count() - 4 }} more projects</summary>
                                @foreach($assignedProjects->skip(4) as $project)
                                    <x-workspace-project :project="$project"/>
                                @endforeach
                            </details>
                        @endif
                    @endif
                </div>
                @can('manage-projects')
                    <div class="panel-footer"><a href="{{ route('projects.index') }}" class="text-link text-sm">View all projects</a>@if($assignedProjectCount > $assignedProjects->count())<span class="form-help ml-2">Showing {{ $assignedProjects->count() }} of {{ $assignedProjectCount }}</span>@endif</div>
                @else
                    @if($viewer->isLeadDesigner() && $assignedProjectCount > $assignedProjects->count())
                        <div class="panel-footer"><a href="{{ route('assets.index') }}" class="text-link text-sm">Find files in all projects</a><span class="form-help ml-2">Showing {{ $assignedProjects->count() }} of {{ $assignedProjectCount }} projects</span></div>
                    @endif
                @endcan
            </section>

        </div>

        <section>
            <div class="section-heading"><div><h2>Recently updated</h2><p>{{ $viewer->isClientRep() ? 'Approved work from your brands.' : 'The latest changes across your projects.' }}</p></div><a href="{{ route('assets.index') }}" class="text-link">View library</a></div>
            @if($recentAssets->isNotEmpty())
                <div class="asset-grid">@foreach($recentAssets as $asset)<x-asset-card :asset="$asset"/>@endforeach</div>
            @else
                <x-empty-state title="No assets here yet" :description="$viewer->isClientRep() ? 'Approved files will appear once your team shares them with your assigned brands.' : 'Files appear here when a designer uploads work to one of your projects.'" icon="image"/>
            @endif
        </section>
        <details class="panel disclosure section-gap">
            <summary class="disclosure-summary"><span><x-icon name="clock"/>{{ $viewer->isClientRep() ? 'Your recent downloads' : 'Recent activity' }}</span><span class="form-help">View history</span></summary>
            @forelse($recentActivity as $activity)
                <div class="activity-row">
                    <span class="activity-symbol"><x-icon :name="$activity->action === 'download' ? 'download' : 'file'"/></span>
                    <div>
                        @if($activity->asset)<a href="{{ route('assets.show', $activity->asset) }}" class="activity-title">{{ $activity->asset->title }}</a>@endif
                        <p>{{ $activity->description ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</p>
                        <small>{{ $activity->user?->name ?? 'Team member' }} · </small><time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->diffForHumans() }}</time>
                    </div>
                </div>
            @empty
                <div class="panel-body"><p class="form-help">{{ $viewer->isClientRep() ? 'Your downloads will appear here.' : 'Uploads, reviews, and updates will appear here as your team works.' }}</p></div>
            @endforelse
        </details>
    @endif
    <x-workspace-guide/>
</x-app-layout>
