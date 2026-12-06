@props(['asset'])
@php
    $showPublished = auth()->user()->isInternal() && request('status') === 'available';
    $version = $showPublished ? $asset->currentVersion : $asset->versionFor(auth()->user());
    $status = $asset->archived_at ? 'archived' : ($version?->isExpired() && $version?->isApproved() ? 'expired' : ($version?->status?->value ?? 'draft'));
    $fileType = $version?->file_type ?? 'file';
    $extension = $version ? strtoupper(pathinfo($version->original_name, PATHINFO_EXTENSION)) : 'FILE';
@endphp
<a href="{{ route('assets.show', $asset) }}" {{ $attributes->merge(['class' => 'asset-card']) }} aria-label="View {{ $asset->title }}">
    <div class="asset-visual" x-data="{ previewFailed: false }">
        @if($version && $fileType === 'image')
            <img src="{{ route('versions.preview', $version) }}"  alt="{{ $asset->alt_text ?: $asset->title }}" loading="lazy" x-show="!previewFailed" x-on:error="previewFailed = true">
            <div class="asset-preview-placeholder" x-show="previewFailed" x-cloak>
                <x-icon name="image"/><p>Image could not be loaded</p><small>Open the asset for details, or ask an administrator to check the file.</small>
            </div>
        @else
            <div class="asset-preview-placeholder">
                <x-icon :name="$fileType === 'video' ? 'video' : 'file'"/>
                <p>{{ $fileType === 'pdf' ? 'PDF document' : ($fileType === 'video' ? 'Video file' : 'Asset file') }}</p>
                <small>{{ $version ? number_format($version->file_size / 1024 / 1024, 2).' MiB' : 'File details' }}</small>
            </div>
        @endif
        <span class="asset-format">{{ $extension }}</span>
    </div>
    <div class="asset-card-body">
        <div class="asset-card-status"><x-status-badge :status="$status"/><span class="asset-card-version">v{{ $version?->version ?? 1 }}</span></div>
        <p class="asset-brand">{{ $asset->project?->brand?->name ?? $asset->client?->name ?? 'Unassigned brand' }}</p>
        <h3>{{ $asset->title }}</h3>
        <p class="asset-card-context"><x-icon name="folder"/><span>{{ $asset->project?->name ?? 'No project' }}</span></p>
        @if($showPublished && $asset->latestVersion?->id !== $version?->id)
            <p class="asset-published">Showing the published file · A newer version is in progress</p>
        @endif
        @if($status === 'approved' && $version?->expires_at && $version->expires_at->between(now(), now()->addDays(14)))
            <p class="asset-expiry">Usage expires {{ $version->expires_at->format('M j') }}</p>
        @elseif(auth()->user()->isInternal() && $asset->currentVersion && $asset->current_version_id !== $version?->id && $asset->isAvailable())
            <p class="asset-published">v{{ $asset->currentVersion->version }} is still available to clients</p>
        @endif
        <div class="asset-card-bottom">
            <span>{{ $asset->designer?->name ?? 'Team member' }}</span>
            <time datetime="{{ $asset->updated_at?->toIso8601String() }}" title="Updated {{ $asset->updated_at?->format('M j, Y · g:i A') }}">{{ $asset->updated_at?->format('M j, Y') }}</time>
        </div>
    </div>
</a>
