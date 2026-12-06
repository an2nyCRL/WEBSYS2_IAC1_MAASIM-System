@php
    $fileInputId = $fileInputId ?? 'asset-file';
    $requiredFile = $requiredFile ?? true;
    $usageVersion = $usageVersion ?? $asset?->latestVersion;
@endphp
<div class="form-stack">
    <div class="form-field" x-data="filePicker">
        <label for="{{ $fileInputId }}" class="form-label">{{ $requiredFile ? 'File' : 'Replace file' }} @if($requiredFile)<span class="required-mark" aria-hidden="true">*</span>@else<span class="muted font-normal">(optional)</span>@endif</label>
        <div class="drop-zone" :class="{ 'is-dragging': dragging, 'has-file': fileName }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
            <span class="upload-icon"><x-icon name="upload"/></span>
            <strong x-text="fileName ? 'File selected' : 'Drop a file here'"></strong>
            <p class="form-help">Images, PDFs, and video files · Up to 50 MiB</p>
            <button type="button" x-ref="browseFiles" class="btn btn-secondary" @click="$refs.fileInput.click()" x-text="fileName ? 'Choose a different file' : 'Browse files'"></button>
            <input id="{{ $fileInputId }}" class="sr-only" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.mp4,.mov" @required($requiredFile) x-ref="fileInput" @change="update($event.target.files)" aria-describedby="{{ $fileInputId }}-help" @error('file') aria-invalid="true" @enderror>
        </div>
        <div class="file-selection" x-show="fileName" x-cloak>
            <img class="upload-preview" :src="previewUrl || undefined" alt="Selected file preview" x-show="previewUrl">
            <div class="min-w-0"><strong class="break-anywhere" x-text="fileName"></strong><p class="form-help" x-text="fileSize"></p></div>
            <button type="button" class="icon-button" @click="clear()" aria-label="Remove selected file"><x-icon name="close"/></button>
        </div>
        <p class="field-error" x-show="error" x-text="error" role="alert" x-cloak></p>
        <p id="{{ $fileInputId }}-help" class="form-help">JPG, JPEG, PNG, WEBP, GIF, PDF, MP4, or MOV. One file per version.</p>
        @unless($requiredFile)<p class="form-help">Current file: <strong>{{ $usageVersion?->original_name }}</strong>. Leave the selection empty to keep it.</p>@endunless
        @error('file')<p class="field-error">{{ $message }}</p>@enderror
        @if($errors->any())<p class="form-help">File selections are not kept after a validation error. @if($requiredFile)Choose your file again before saving.@elseChoose a replacement again if you want to change the file.@endif</p>@endif
    </div>
    <div class="form-field">
        <label for="{{ $fileInputId }}-rights" class="form-label">Usage rights <span class="required-mark" aria-hidden="true">*</span></label>
        <textarea id="{{ $fileInputId }}-rights" name="usage_rights" rows="3" maxlength="500" placeholder="e.g. Use on the brand's website and social channels. No print use." required aria-describedby="{{ $fileInputId }}-rights-help" @error('usage_rights') aria-invalid="true" @enderror>{{ old('usage_rights', $usageVersion?->usage_rights ?? '') }}</textarea>
        <p id="{{ $fileInputId }}-rights-help" class="form-help">Include allowed channels, territories, and any license restrictions.</p>
        @error('usage_rights')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-field">
        <label for="{{ $fileInputId }}-expiry" class="form-label">Usage expiry <span class="muted font-normal">(optional)</span></label>
        <input id="{{ $fileInputId }}-expiry" name="expires_at" type="date" min="{{ now()->toDateString() }}" value="{{ old('expires_at', $requiredFile ? null : $usageVersion?->expires_at?->toDateString()) }}" aria-describedby="{{ $fileInputId }}-expiry-help" @error('expires_at') aria-invalid="true" @enderror>
        <p id="{{ $fileInputId }}-expiry-help" class="form-help">Downloads stop at the end of this date in {{ config('app.timezone') }}. Leave blank for no expiry.</p>
        @error('expires_at')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    @error('review')<div class="notice notice-warning" role="alert"><x-icon name="info"/><p>{{ $message }}</p></div>@enderror
</div>
