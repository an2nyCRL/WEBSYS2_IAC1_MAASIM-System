@props(['asset'])
@php
$version = $asset->versionFor(auth()->user());
$status = $asset->archived_at ? 'archived' : (($version?->status?->value === 'approved' && $version?->expires_at && $version->expires_at->lte(now())) ? 'expired' : ($version?->status?->value ?? 'draft'));
$fileType = $version?->file_type ?? 'file';
@endphp
<a href="{{ route('assets.show', $asset) }}" class="asset-card" aria-label="View {{ $asset->title }}"><div class="asset-visual">
@if($version && $fileType === 'image')<img src="{{ route('versions.preview', $version) }}" alt="" loading="lazy" />
@else<div class="asset-preview-placeholder"><x-icon :name="$fileType === 'video' ? 'video' : 'file'"/><p>{{ $fileType === 'pdf' ? 'Brand document' : ($fileType === 'video' ? 'Motion asset' : 'Creative asset') }}</p><small>{{ strtoupper($fileType) }}</small></div>@endif
<span class="asset-format">{{ $version ? strtoupper(pathinfo($version->original_name, PATHINFO_EXTENSION)) : 'ASSET' }}</span><span class="asset-visual-status"><x-status-badge :status="$status"/></span></div>
<div class="asset-card-body"><p class="asset-brand">{{ $asset->project?->brand?->name ?? $asset->client?->name ?? 'Unassigned brand' }}</p><h3>{{ $asset->title }}</h3>@if($status === 'approved' && $version?->expires_at && $version->expires_at->between(now(), now()->addDays(14)))<p class="mt-1 text-xs font-medium text-amber-700">Expires {{ $version->expires_at->diffForHumans() }}</p>@endif<div class="asset-card-bottom"><span class="flex items-center gap-1"><x-icon name="folder"/>{{ \Illuminate\Support\Str::limit($asset->project?->name ?? 'No project', 25) }}</span><span>v{{ $version?->version ?? 1 }}</span></div></div></a>
