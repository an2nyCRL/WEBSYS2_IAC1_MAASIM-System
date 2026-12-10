@php
    $editing = isset($asset) && $asset->exists;
    $selectedProject = old('project_id', $editing ? $asset->project_id : request('project_id', $projects->count() === 1 ? $projects->first()->id : null));
    $selectedTags = (array) old('tags', session()->hasOldInput() ? [] : ($editing ? $asset->tags->pluck('id')->all() : []));
    $detailsOpen = filled(old('description', $asset->description ?? ''))
        || filled(old('alt_text', $asset->alt_text ?? ''))
        || count($selectedTags) > 0
        || $errors->hasAny(['description', 'alt_text', 'tags', 'tags.*']);
@endphp
<div class="form-stack">
    <div class="form-field" x-data="{
        hasProject: false, brand: '', reviewer: '', ready: false,
        syncProject() {
            const option = this.$refs.project.selectedOptions[0];
            this.hasProject = !!option?.value;
            this.brand = option?.dataset.brand || '';
            this.reviewer = option?.dataset.reviewer || '';
            this.ready = option?.dataset.ready === '1';
            this.$dispatch('reviewer-selected', this.ready);
        }
    }" x-init="syncProject()">
        <label for="project-id" class="form-label">Project <span class="required-mark" aria-hidden="true">*</span></label>
        <select id="project-id" name="project_id" required @disabled($editing) x-ref="project" @change="syncProject()" aria-describedby="project-help" @error('project_id') aria-invalid="true" @enderror>
            <option value="">Choose a project</option>
            @foreach($projects as $project)
                <option value="{{ $project->id }}" data-brand="{{ $project->brand?->name ?? 'No brand assigned' }}" data-reviewer="{{ $project->accountManager?->name ?? 'No manager assigned' }}" data-ready="{{ $project->accountManager?->is_active && $project->accountManager?->isAccountManager() ? '1' : '0' }}" @selected($selectedProject == $project->id)>{{ $project->client?->name }} / {{ $project->name }}</option>
            @endforeach
        </select>
        @if($editing)
            <input type="hidden" name="project_id" value="{{ $asset->project_id }}">
            <p id="project-help" class="form-help">Project ownership stays fixed so existing access and approval history remain correct.</p>
        @else
            <p id="project-help" class="form-help">Your client, brand, and reviewer come from this project.</p>
        @endif
        @error('project_id')<p class="field-error">{{ $message }}</p>@enderror
        <div class="project-context" x-show="hasProject" x-cloak>
            <div><span class="form-help">Brand</span><strong x-text="brand"></strong></div>
            <div><span class="form-help">Account manager</span><strong x-text="reviewer"></strong></div>
            <p class="form-help" x-show="ready">Submitting sends this version to the project's account manager.</p>
            <p class="field-error" x-show="!ready">Save as a draft for now. An administrator needs to assign an active account manager before you can submit.</p>
        </div>
    </div>

    <div class="form-field">
        <label class="form-label" for="title">Asset title <span class="required-mark" aria-hidden="true">*</span></label>
        <input id="title" type="text" name="title" value="{{ old('title', $asset->title ?? '') }}" maxlength="180" required placeholder="e.g. Summer campaign — main banner" @error('title') aria-invalid="true" @enderror>
        @error('title')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <details class="disclosure" @if($detailsOpen) open @endif>
        <summary class="disclosure-summary"><span>More details <span class="muted font-normal">(optional)</span></span><span class="form-help">Description, alt text & tags</span></summary>
        <div class="disclosure-body form-stack">
            <div class="form-field">
                <label for="description" class="form-label">Description <span class="muted font-normal">(optional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="3000" @error('description') aria-invalid="true" @enderror placeholder="Add context, requested changes, or intended use.">{{ old('description', $asset->description ?? '') }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="alt-text" class="form-label">Alt text for screen readers <span class="muted font-normal">(optional)</span></label>
                <textarea id="alt-text" name="alt_text" rows="2" maxlength="300" aria-describedby="alt-text-help" @error('alt_text') aria-invalid="true" @enderror placeholder="e.g. Green coffee-cup logo on a cream background">{{ old('alt_text', $asset->alt_text ?? '') }}</textarea>
                <p id="alt-text-help" class="form-help">Describe what the image shows for people who cannot see it. If left blank, the asset title is used.</p>
                @error('alt_text')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <fieldset class="form-field" x-data="{ query: '' }">
                <legend class="form-label">Tags <span class="muted font-normal">(optional)</span></legend>
                <p class="form-help">Choose up to 12 labels to help others find this asset.</p>
                @if($tags->isNotEmpty())
                    <label for="tag-search" class="sr-only">Find a tag</label>
                    <input id="tag-search" type="search" x-model="query" placeholder="Find a tag" autocomplete="off">
                    <div class="tag-picker">
                        @foreach($tags as $tag)
                            <label class="tag-option" x-show="$el.textContent.toLowerCase().includes(query.toLowerCase())">
                                <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags))>
                                <span>{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="form-help">No tags have been added yet. You can still save this asset.</p>
                @endif
                @error('tags')<p class="field-error">{{ $message }}</p>@enderror
                @error('tags.*')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
        </div>
    </details>
</div>
