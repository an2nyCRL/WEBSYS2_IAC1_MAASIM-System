<div class="form-stack">
    <div x-data="filePicker">
        <label for="{{ $fileInputId ?? 'asset-file' }}" class="drop-zone" :class="{ 'is-dragging': dragging }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
            <span class="upload-icon"><x-icon name="upload"/></span>
            <strong x-text="fileName || 'Drop your file here, or browse'"></strong>
            <small x-show="!fileName">JPG, PNG, WEBP, GIF, PDF, MP4 or MOV · Up to 50 MiB</small>
            <small x-show="fileName" x-text="fileSize"></small>
            <input id="{{ $fileInputId ?? 'asset-file' }}" class="sr-only" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.mp4,.mov" required x-ref="fileInput" @change="update($event.target.files)">
        </label>
    </div>
    <div class="form-field">
        <label for="usage-rights" class="form-label">Usage rights</label>
        <textarea id="usage-rights" name="usage_rights" rows="2" maxlength="500" placeholder="For example: Approved for digital campaigns and social media." required>{{ old('usage_rights', $asset?->latestVersion?->usage_rights ?? '') }}</textarea>
        <p class="form-help">Describe permitted channels, territories, or license restrictions for this version.</p>
    </div>
    <div class="form-field">
        <label for="expires-at" class="form-label">Usage expiry <span class="muted font-normal">(optional)</span></label>
        <input id="expires-at" name="expires_at" type="date" min="{{ now()->toDateString() }}" value="{{ old('expires_at') }}">
        <p class="form-help">Downloads stop at the end of the selected date ({{ config('app.timezone') }}). Leave blank if there is no expiry.</p>
    </div>
    <input type="hidden" name="submit_for_review" value="0">
    <label class="checkbox-line">
        <input type="checkbox" name="submit_for_review" value="1" @checked(old('submit_for_review', true))>
        <span><strong>Submit for review</strong><br><span class="form-help">Uncheck to save this version as a draft.</span></span>
    </label>
</div>
