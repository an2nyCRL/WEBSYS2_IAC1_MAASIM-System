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
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $versions = AssetVersion::query()->awaitingReviewFor($request->user())
            ->with(['asset.client', 'asset.project.brand', 'asset.project.accountManager', 'asset.designer', 'asset.latestVersion', 'uploader'])
            ->orderBy('created_at')->orderBy('id')->paginate(15);

        return view('approvals.index', compact('versions'));
    }
}
