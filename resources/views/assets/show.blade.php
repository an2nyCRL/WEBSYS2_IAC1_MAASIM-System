<x-app-layout>
    @php
        $viewer = auth()->user();
        $version = $asset->versionFor($viewer);
        $isInternal = $viewer->isInternal();
        $visibleVersions = $isInternal ? $asset->versions : collect([$asset->currentVersion])->filter();
        $status = $asset->archived_at ? 'archived' : ($version?->isApproved() && $version?->isExpired() ? 'expired' : ($version?->status?->value ?? 'draft'));
        $published = $asset->currentVersion;
        $hasWorkingCopy = $isInternal && $published && $version && $published->id !== $version->id;
        $reviewer = $isInternal ? $asset->project?->accountManager : null;
        $reviewerReady = $reviewer?->is_active && $reviewer?->isAccountManager();
    @endphp

    <x-page-heading :title="$asset->title" :description="$asset->project?->brand?->name.' / '.$asset->project?->name" eyebrow="Asset library">
        <a href="{{ route('assets.index', ['project_id' => $asset->project_id]) }}" class="btn btn-secondary">Back to project assets</a>
        @can('update', $asset)
            <a href="{{ route('assets.edit', $asset) }}" class="btn btn-secondary"><x-icon name="edit"/>{{ $status === 'draft' ? 'Edit draft' : 'Edit details' }}</a>
        @endcan
        @can('download', $asset)
            <a href="{{ route('assets.download', $asset) }}" class="btn btn-primary"><x-icon name="download"/>Download approved · v{{ $published->version }}</a>
        @endcan
    </x-page-heading>

    <div id="review" class="detail-status">
        <div class="flex flex-wrap items-center gap-3"><x-status-badge :status="$status"/><strong>{{ $isInternal ? 'Latest version' : 'Approved version' }} {{ $version?->version ?? '—' }}</strong></div>
        @if($asset->archived_at)
            <p>This asset is archived. Client and API downloads are paused until it is restored.</p>
        @elseif($isInternal && $status === 'pending')
            <p>Waiting for {{ $reviewerReady ? $reviewer->name : 'an active project account manager' }} to review this version.</p>
            @can('review', $asset)<a href="#review-decision" class="text-link">Go to review decision</a>@endcan
        @elseif($isInternal && $status === 'draft')
            <p>This version is a draft. Check the file and usage rights, then send it to the project account manager.</p>
            @can('submit', $asset)
                <form method="POST" action="{{ route('versions.submit', $version) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit" @disabled(!$reviewerReady)>Submit for review</button>
                </form>
            @endcan
        @elseif($isInternal && $status === 'rejected')
            <p>Changes were requested. Read the feedback below, then upload a revised file.</p>
            @can('uploadVersion', $asset)<a href="#new-version" class="text-link">Upload a revision</a>@endcan
        @elseif($status === 'expired')
            <p>This version's usage period has ended. A new approved version with valid rights is needed before it can be downloaded.</p>
            @can('uploadVersion', $asset)<a href="#new-version" class="text-link">Upload a new version</a>@endcan
        @elseif($status === 'approved')
            <p>This version is approved and available for download. Check the usage rights before using the file.</p>
        @endif
    </div>

    @if($isInternal && !$reviewerReady && in_array($status, ['draft', 'pending'], true))
        <div class="notice notice-warning"><x-icon name="info"/><div><strong>This project needs an active account manager.</strong><p>An administrator must update the project assignment before this version can proceed through review.</p></div></div>
    @endif
    @if($hasWorkingCopy && !$asset->archived_at)
        <div class="notice notice-neutral"><x-icon name="info"/><p>You are previewing version {{ $version->version }}. {{ $asset->isAvailable() ? 'Clients still receive approved version '.$published->version.'.' : 'The previous approved version is not currently available for download.' }} The download button always uses the current approved file.</p></div>
    @endif
    @if($version?->rejection_reason)
        <div class="notice notice-warning"><x-icon name="review"/><div><strong>Review feedback</strong><p class="whitespace-pre-line">{{ $version->rejection_reason }}</p></div></div>
    @endif

    <div class="detail-grid">
        <div class="form-stack">
            <section class="panel" id="file-preview">
                <div class="panel-heading"><div class="min-w-0"><h2>File preview</h2><p class="form-help break-anywhere">{{ $version?->original_name ?? 'No file attached' }}</p></div>@if($version)<span class="tag">v{{ $version->version }}</span>@endif</div>
                <div class="detail-preview">
                    @if($version && $version->file_type === 'image')
                        <div class="image-preview" x-data="{ previewFailed: false }">
                            <img src="{{ route('versions.preview', $version) }}" alt="{{ $asset->alt_text ?: 'Preview of '.$asset->title }}" x-show="!previewFailed" x-on:error="previewFailed = true">
                            <div class="asset-preview-placeholder" x-show="previewFailed" x-cloak><x-icon name="image"/><p>Image could not be loaded</p><small>The file may be missing from storage. Try refreshing the page, or ask the project manager or an administrator to check it.</small></div>
                        </div>
                    @elseif($version && $version->file_type === 'video')
                        <video controls preload="metadata" src="{{ route('versions.preview', $version) }}" aria-label="Preview of {{ $asset->title }}"></video>
                    @elseif($version && $version->file_type === 'pdf')
                        <div class="pdf-preview">
                            <object class="pdf-document" data="{{ route('versions.preview', $version) }}" type="application/pdf" aria-label="PDF preview of {{ $asset->title }}">
                                <div class="asset-preview-placeholder"><x-icon name="file"/><p>PDF document</p><small>This browser cannot display the PDF here.</small></div>
                            </object>
                            <div class="pdf-preview-actions"><p class="form-help">Use your browser's viewer if the preview does not load.</p><a href="{{ route('versions.preview', $version) }}" class="btn btn-secondary btn-sm" target="_blank" rel="noopener"><x-icon name="file"/>Open PDF<span class="sr-only"> in a new tab</span></a></div>
                        </div>
                    @else
                        <div class="asset-preview-placeholder"><x-icon name="file"/><p>No file to preview</p></div>
                    @endif
                </div>
            </section>

            @if($version && $version->status->value === 'pending')
                @can('review', $asset)
                    <section class="panel review-decision" id="review-decision">
                        <div class="panel-heading"><h2>Review version {{ $version->version }}</h2><x-icon name="review"/></div>
                        <div class="panel-body form-stack">
                            <p class="form-help">Check the file and its usage rights. Approving publishes this version to the assigned brand and replaces any previous approved file.</p>
                            <form method="POST" action="{{ route('versions.approve', $version) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary"><x-icon name="check"/>Approve version</button>
                            </form>
                            <details class="disclosure" @if($errors->has('rejection_reason')) open @endif>
                                <summary class="disclosure-summary"><span>Request changes instead</span></summary>
                                <form method="POST" action="{{ route('versions.reject', $version) }}" class="disclosure-body form-stack">
                                    @csrf
                                    <div class="form-field">
                                        <label for="review-feedback" class="form-label">Return for revision</label>
                                        <textarea id="review-feedback" name="rejection_reason" required minlength="5" maxlength="2000" placeholder="Tell the designer what needs to change." rows="3" aria-describedby="review-feedback-help" @error('rejection_reason') aria-invalid="true" @enderror>{{ old('rejection_reason') }}</textarea>
                                        <p id="review-feedback-help" class="form-help">Feedback is required when returning a version. Include at least 5 characters.</p>
                                        @error('rejection_reason')<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <button type="submit" class="btn btn-secondary">Request changes</button>
                                </form>
                            </details>
                            <a href="{{ route('approvals.index') }}" class="text-link">Back to approval queue</a>
                        </div>
                    </section>
                @endcan
            @endif

            @if($asset->description)
                <section class="panel"><div class="panel-heading"><h2>About this asset</h2></div><div class="panel-body"><p class="body-copy whitespace-pre-line">{{ $asset->description }}</p></div></section>
            @endif

            <details class="panel disclosure" id="version-history">
                <summary class="panel-heading disclosure-summary"><span>{{ $isInternal ? 'Version history' : 'Approved version' }}</span><span class="form-help">{{ $visibleVersions->count() }} {{ \Illuminate\Support\Str::plural('version', $visibleVersions->count()) }}</span></summary>
                <div class="versions-list">
                    @forelse($visibleVersions as $item)
                        <article class="version-row">
                            <div class="version-main">
                                <div class="version-info">
                                    <span class="version-number">v{{ $item->version }}</span>
                                    <div class="min-w-0">
                                        <p>{{ $item->original_name }}</p>
                                        <small>{{ $item->uploader?->name ?? 'Team member' }} · <time datetime="{{ $item->created_at?->toIso8601String() }}">{{ $item->created_at?->format('M j, Y · g:i A') }}</time></small>
                                        <div class="flex flex-wrap items-center gap-2 mt-2">
                                            <x-status-badge :status="$item->status"/>
                                            @if($asset->current_version_id === $item->id)<span class="tag">Current approved</span>@endif
                                            @if($item->isExpired())<x-status-badge status="expired"/>@endif
                                            @if($isInternal && $item->id === $version?->id)<span class="form-help">Latest version</span>@endif
                                        </div>
                                    </div>
                                </div>
                                <a href="{{ route('versions.preview', $item) }}" class="btn btn-secondary btn-sm" target="_blank" rel="noopener"><x-icon name="eye"/>Preview<span class="sr-only"> version {{ $item->version }} in a new tab</span></a>
                            </div>
                            @if($item->rejection_reason)<div class="version-note"><strong>Review feedback:</strong> {{ $item->rejection_reason }}</div>@endif
                        </article>
                    @empty
                        <div class="panel-body"><p class="form-help">There are no versions available.</p></div>
                    @endforelse
                </div>
            </details>

            @can('uploadVersion', $asset)
                <details class="panel disclosure" id="new-version" @if(in_array($status, ['rejected', 'expired'], true) || $errors->hasAny(['file', 'usage_rights', 'expires_at', 'review'])) open @endif>
                    <summary class="panel-heading disclosure-summary"><span>Upload a new version</span><x-icon name="upload"/></summary>
                    <form method="POST" action="{{ route('assets.versions.store', $asset) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="panel-body form-stack">
                            <p class="form-help">The version history stays attached to this asset. A new file only reaches clients after approval.</p>
                            @unless($reviewerReady)<div class="notice notice-warning"><x-icon name="info"/><p>Save a draft until an administrator assigns an active project account manager.</p></div>@endunless
                            @include('assets.partials.upload', ['asset' => $asset, 'fileInputId' => 'version-file'])
                            <div class="form-actions">
                                <button type="submit" name="submit_for_review" value="{{ $reviewerReady ? '1' : '0' }}" class="btn btn-primary"><x-icon name="upload"/>{{ $reviewerReady ? 'Upload & submit' : 'Save draft' }}</button>
                                @if($reviewerReady)<button type="submit" name="submit_for_review" value="0" class="btn btn-secondary">Save draft</button>@endif
                            </div>
                        </div>
                    </form>
                </details>
            @endcan

            @if($isInternal)
                <details class="panel disclosure" aria-labelledby="asset-activity-heading">
                    <summary class="panel-heading disclosure-summary"><span id="asset-activity-heading">Activity history</span><span class="form-help">Latest 30 events</span></summary>
                    @forelse($asset->activities as $activity)
                        <div class="activity-row"><span class="activity-dot"></span><div class="min-w-0 break-anywhere"><p>{{ $activity->description ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</p><small>{{ $activity->user?->name ?? 'System' }} · <time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->format('M j, Y · g:i A') }}</time></small></div></div>
                    @empty
                        <div class="panel-body"><p class="form-help">Uploads, reviews, and downloads will appear here.</p></div>
                    @endforelse
                </details>
            @endif
        </div>

        <aside class="form-stack detail-aside">
            @if($version)
                <section class="panel">
                    <div class="panel-heading"><h2>Usage rights · v{{ $version->version }}</h2><x-icon name="shield"/></div>
                    <div class="panel-body form-stack">
                        <p class="body-copy whitespace-pre-line">{{ $version->usage_rights ?: 'No usage notes provided.' }}</p>
                        <dl class="metadata-list">
                            <div class="metadata-row"><dt>Expires</dt><dd>{{ $version->expires_at?->format('M j, Y · g:i A') ?? 'No expiry' }}</dd></div>
                            @if($version->expires_at)<div class="metadata-row"><dt>Time zone</dt><dd>{{ config('app.timezone') }}</dd></div>@endif
                            @if($version->approved_at)<div class="metadata-row"><dt>Approved</dt><dd>{{ $version->approved_at->format('M j, Y') }}<br>{{ $version->approver?->name }}</dd></div>@endif
                        </dl>
                    </div>
                </section>
            @endif

            <section class="panel">
                <div class="panel-heading"><h2>Asset details</h2><x-icon name="info"/></div>
                <div class="panel-body">
                    <dl class="metadata-list">
                        <div class="metadata-row"><dt>Client</dt><dd>{{ $asset->client?->name ?? '—' }}</dd></div>
                        <div class="metadata-row"><dt>Brand</dt><dd>{{ $asset->project?->brand?->name ?? '—' }}</dd></div>
                        <div class="metadata-row"><dt>Project</dt><dd>{{ $asset->project?->name ?? '—' }}</dd></div>
                        <div class="metadata-row"><dt>Designer</dt><dd>{{ $asset->designer?->name ?? '—' }}</dd></div>
                        @if($isInternal)<div class="metadata-row"><dt>Reviewer</dt><dd>{{ $reviewer?->name ?? 'Unassigned' }}@if($reviewer && !$reviewerReady) <span class="field-error">(inactive)</span>@endif</dd></div>@endif
                        <div class="metadata-row"><dt>Created</dt><dd>{{ $asset->created_at?->format('M j, Y') }}</dd></div>
                        @if($version)
                            <div class="metadata-row"><dt>Previewing</dt><dd>Version {{ $version->version }}</dd></div>
                            <div class="metadata-row"><dt>Format</dt><dd>{{ strtoupper(pathinfo($version->original_name, PATHINFO_EXTENSION)) }}</dd></div>
                            <div class="metadata-row"><dt>File size</dt><dd>{{ number_format($version->file_size / 1024 / 1024, 2) }} MiB</dd></div>
                        @endif
                    </dl>
                    @if($asset->tags->isNotEmpty())
                        <div class="asset-detail-tags"><h3 class="form-label">Tags</h3><div class="flex flex-wrap gap-2">@foreach($asset->tags as $tag)<a href="{{ route('assets.index', ['tag_id' => $tag->id]) }}" class="tag">{{ $tag->name }}</a>@endforeach</div></div>
                    @endif
                </div>
            </section>

            @if($hasWorkingCopy)
                <section class="panel published-version">
                    <div class="panel-heading"><h2>Published version</h2><span class="tag">v{{ $published->version }}</span></div>
                    <div class="panel-body form-stack">
                        <p class="form-help">{{ $asset->isAvailable() ? 'This is the file currently available to clients.' : 'This file is not available for client downloads right now.' }}</p>
                        <p class="break-anywhere">{{ $published->original_name }}</p>
                        <p class="form-help whitespace-pre-line">{{ $published->usage_rights }}</p>
                        <p class="form-help">Expiry: {{ $published->expires_at?->format('M j, Y') ?? 'No expiry' }}</p>
                        <a href="{{ route('versions.preview', $published) }}" class="btn btn-secondary" target="_blank" rel="noopener">Preview approved file<span class="sr-only"> in a new tab</span></a>
                    </div>
                </section>
            @endif

            @if($asset->archived_at)
                @can('restore', $asset)
                    <section class="panel"><div class="panel-body form-stack"><p class="form-help">Restore this asset to the library. Approval and usage dates still determine whether clients can download it.</p><form method="POST" action="{{ route('assets.restore', $asset) }}">@csrf @method('PATCH')<button class="btn btn-secondary w-full" type="submit"><x-icon name="restore"/>Restore asset</button></form></div></section>
                @endcan
            @else
                @can('archive', $asset)
                    <details class="panel disclosure"><summary class="panel-heading disclosure-summary"><span>Archive asset</span><x-icon name="archive"/></summary><div class="panel-body form-stack"><p class="form-help">Stop distribution while keeping the file and its history. You can restore it later.</p><form method="POST" action="{{ route('assets.archive', $asset) }}" data-confirm="Archive this asset and pause all client and API downloads?">@csrf @method('PATCH')<button class="btn btn-secondary w-full" type="submit">Confirm archive</button></form></div></details>
                @endcan
            @endif
        </aside>
    </div>
</x-app-layout>
