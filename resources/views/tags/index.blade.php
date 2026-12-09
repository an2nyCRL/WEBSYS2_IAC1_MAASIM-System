<x-app-layout>
    <x-page-heading title="Tags" description="Find and manage the labels used across your asset library." eyebrow="Library organization">
        <a href="#new-tag" data-open-panel="new-tag" class="btn btn-primary"><x-icon name="plus" />Add tag</a>
    </x-page-heading>

    <form method="GET" action="{{ route('tags.index') }}" class="library-toolbar management-toolbar" role="search">
        <div class="filter-line">
            <div class="filter-select flex-1">
                <label for="tags-search">Find a tag</label>
                <input id="tags-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search tags">
            </div>
            <div class="flex gap-2 self-end">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if(request()->filled('q'))
                    <a href="{{ route('tags.index') }}" class="btn btn-quiet">Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="management-list">
        <section class="panel">
            <div class="panel-heading">
                <h2>All tags</h2>
                <span class="form-help">{{ number_format($tags->total()) }} {{ Str::plural('tag', $tags->total()) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Tag</th><th scope="col">Category</th><th scope="col">Assets</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse($tags as $tag)
                            <tr>
                                <td><a href="{{ route('assets.index', ['tag_id' => $tag->id]) }}" class="tag">{{ $tag->name }}</a></td>
                                <td>{{ ucwords(str_replace('_', ' ', $tag->type)) }}</td>
                                <td>{{ number_format($tag->assets_count ?? 0) }}</td>
                                <td>
                                    @php($editingRecord = old('_editing') === 'tags-'.$tag->id)
                                    <details class="inline-editor" @if($editingRecord) open @endif>
                                        <summary>Edit tag</summary>
                                        <form method="POST" action="{{ route('tags.update', $tag) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="_editing" value="tags-{{ $tag->id }}">
                                            <div class="form-field">
                                                <label for="tag-name-{{ $tag->id }}" class="form-label">Tag name</label>
                                                <input type="text" id="tag-name-{{ $tag->id }}" name="name" value="{{ $editingRecord ? old('name') : $tag->name }}" required maxlength="70" aria-describedby="tag-name-{{ $tag->id }}-error" @if($editingRecord && $errors->has('name')) aria-invalid="true" @endif>
                                                <x-input-error id="tag-name-{{ $tag->id }}-error" :messages="$editingRecord ? $errors->get('name') : []" />
                                            </div>
                                            <div class="form-field">
                                                <label for="tag-type-{{ $tag->id }}" class="form-label">Category</label>
                                                <select id="tag-type-{{ $tag->id }}" name="type" aria-describedby="tag-type-{{ $tag->id }}-error" @if($editingRecord && $errors->has('type')) aria-invalid="true" @endif>
                                                    @foreach(['general' => 'General', 'campaign_season' => 'Campaign season', 'format' => 'Format', 'usage_rights' => 'Usage rights'] as $value => $label)
                                                        <option value="{{ $value }}" @selected(($editingRecord ? old('type') : $tag->type) === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <x-input-error id="tag-type-{{ $tag->id }}-error" :messages="$editingRecord ? $errors->get('type') : []" />
                                            </div>
                                            <p class="form-help">Changes apply wherever this tag is used.</p>
                                            <div class="form-actions">
                                                <button type="submit" class="btn btn-primary btn-sm">Save tag</button>
                                                <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                                            </div>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">{{ request()->filled('q') ? 'No tags match that search. Try another label or clear the search.' : 'No tags yet. Choose Add tag, then use it when uploading an asset.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <details class="panel creation-panel" id="new-tag" @if($errors->any() && !old('_editing')) open @endif>
            <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add tag</span><span class="form-help">Campaign, format, or usage label</span></summary>
            <form method="POST" action="{{ route('tags.store') }}" class="panel-body form-stack">
                @csrf
                <div class="form-row">
                    <div class="form-field">
                        <label for="tag-name" class="form-label">Tag name</label>
                        <input type="text" id="tag-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="70" placeholder="For example: print-ready" aria-describedby="tag-name-error" @if(!old('_editing') && $errors->has('name')) aria-invalid="true" @endif>
                        <x-input-error id="tag-name-error" :messages="!old('_editing') ? $errors->get('name') : []" />
                    </div>
                    <div class="form-field">
                        <label for="tag-type" class="form-label">Category</label>
                        <select id="tag-type" name="type" aria-describedby="tag-type-error" @if(!old('_editing') && $errors->has('type')) aria-invalid="true" @endif>
                            @foreach(['general' => 'General', 'campaign_season' => 'Campaign season', 'format' => 'Format', 'usage_rights' => 'Usage rights'] as $value => $label)
                                <option value="{{ $value }}" @selected((old('_editing') ? 'general' : old('type', 'general')) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="tag-type-error" :messages="!old('_editing') ? $errors->get('type') : []" />
                    </div>
                </div>
                <p class="form-help">Names are saved in lowercase. Tags help with searching; they do not change who can access a file.</p>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create tag</button>
                    <button type="button" class="btn btn-secondary" data-close-panel>Cancel</button>
                </div>
            </form>
        </details>
    </div>
    <div class="pagination-wrap">{{ $tags->links() }}</div>
</x-app-layout>
