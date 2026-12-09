<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-tags');
        $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1']]);
        $tags = Tag::query()->withCount(['assets' => fn ($query) => $query->visibleTo($request->user())->whereNull('assets.archived_at')])
            ->when($request->filled('q'), fn ($query) => $query->whereLike('name', '%'.$request->string('q').'%'))
            ->orderBy('type')->orderBy('name')->orderBy('id')->paginate(24)->withQueryString();

        return view('tags.index', compact('tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-tags');
        if (is_string($request->input('name'))) {
            $request->merge(['name' => Str::lower(Str::squish($request->input('name')))]);
        }
        Tag::create($request->validate($this->rules()));

        return redirect()->route('tags.index')->with('success', 'Tag created.');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        Gate::authorize('manage-tags');
        if (is_string($request->input('name'))) {
            $request->merge(['name' => Str::lower(Str::squish($request->input('name')))]);
        }
        $tag->update($request->validate($this->rules($tag)));

        return redirect()->route('tags.index')->with('success', 'Tag updated across the asset library.');
    }

    private function rules(?Tag $tag = null): array
    {
        return [
            'name' => ['required', 'string', 'max:70', Rule::unique('tags')->ignore($tag)],
            'type' => ['required', Rule::in(['general', 'campaign_season', 'format', 'usage_rights'])],
        ];
    }
}
