@props(['project'])
<div class="assignment-row">
    <div class="assignment-info">
        <a class="assignment-title" href="{{ route('assets.index', ['project_id' => $project->id]) }}">{{ $project->name }}</a>
        <p>{{ $project->client?->name }} · {{ $project->brand?->name ?? 'No brand' }}</p>
        <small>Reviewer: {{ $project->accountManager?->name ?? 'Not assigned' }}@if($project->accountManager && !$project->accountManager->is_active) (inactive)@endif</small>
    </div>
    <div class="assignment-actions">
        <a href="{{ route('assets.index', ['project_id' => $project->id]) }}" class="text-link" aria-label="View files for {{ $project->name }}">View files</a>
        @can('create', \App\Models\Asset::class)
            <a href="{{ route('assets.create', ['project_id' => $project->id]) }}" class="btn btn-secondary btn-sm" aria-label="Upload an asset to {{ $project->name }}"><x-icon name="upload"/>Upload here</a>
        @endcan
    </div>
</div>
