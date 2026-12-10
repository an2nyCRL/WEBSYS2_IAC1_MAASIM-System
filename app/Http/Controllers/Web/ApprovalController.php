<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AssetVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-clients');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $versions = AssetVersion::query()->awaitingReviewFor($request->user())
            ->when($request->filled('q'), fn ($query) => $query->whereHas('asset', fn ($assets) => $assets
                ->where(fn ($matches) => $matches->whereLike('title', '%'.$filters['q'].'%')
                    ->orWhereHas('project', fn ($projects) => $projects->whereLike('name', '%'.$filters['q'].'%')))))
            ->with(['asset.client', 'asset.project.brand', 'asset.project.accountManager', 'asset.designer', 'asset.latestVersion', 'uploader'])
            ->orderBy('created_at')->orderBy('id')->paginate(15)->appends($filters);

        return view('approvals.index', compact('versions'));
    }
}
