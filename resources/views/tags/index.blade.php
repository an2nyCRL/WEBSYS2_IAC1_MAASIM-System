<x-app-layout>
    <x-page-heading title="Tags" description="Use shared labels to find assets across brands and projects." eyebrow="Library organization" />

    <div class="management-list">
        <details class="panel creation-panel" id="new-tag" @if($errors->any() && !old('_editing')) open @endif>
            <summary class="panel-heading"><span class="inline-flex items-center gap-2"><x-icon name="plus" />Add tag</span><span class="form-help">Campaign, format, or usage label</span></summary>
            <form method="POST" action="{{ route('tags.store') }}" class="panel-body form-stack">
                @csrf
                <div class="form-row">
                    <div class="form-field">
                        <label for="tag-name" class="form-label">Tag name</label>
                        <input type="text" id="tag-name" name="name" value="{{ old('_editing') ? '' : old('name') }}" required maxlength="70" placeholder="For example: print-ready">
                    </div>
                    <div class="form-field">
                        <label for="tag-type" class="form-label">Category</label>
                        <select id="tag-type" name="type">
                            @foreach(['general' => 'General', 'campaign_season' => 'Campaign season', 'format' => 'Format', 'usage_rights' => 'Usage rights'] as $value => $label)
                                <option value="{{ $value }}" @selected((old('_editing') ? 'general' : old('type', 'general')) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="form-help">Names are saved in lowercase. Tags help with searching; they do not change who can access a file.</p>
                <div><button type="submit" class="btn btn-primary">Create tag</button></div>
            </form>
        </details>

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
                                                <input type="text" id="tag-name-{{ $tag->id }}" name="name" value="{{ $editingRecord ? old('name') : $tag->name }}" required maxlength="70">
                                            </div>
                                            <div class="form-field">
                                                <label for="tag-type-{{ $tag->id }}" class="form-label">Category</label>
                                                <select id="tag-type-{{ $tag->id }}" name="type">
                                                    @foreach(['general' => 'General', 'campaign_season' => 'Campaign season', 'format' => 'Format', 'usage_rights' => 'Usage rights'] as $value => $label)
                                                        <option value="{{ $value }}" @selected(($editingRecord ? old('type') : $tag->type) === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <p class="form-help">Changes apply wherever this tag is used.</p>
                                            <button type="submit" class="btn btn-primary btn-sm">Save tag</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">No tags yet. Add a label above, then use it when uploading an asset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="pagination-wrap">{{ $tags->links() }}</div>
</x-app-layout>
