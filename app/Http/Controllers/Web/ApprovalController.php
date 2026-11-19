<?php

namespace App\Http\Controllers\Web;

use App\Enums\AssetStatus;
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
        $versions = AssetVersion::query()->where('status', AssetStatus::Pending->value)
            ->whereHas('asset', fn ($q) => $q->visibleTo($request->user())->whereNull('archived_at'))
            ->with(['asset.client', 'asset.project.brand', 'asset.designer', 'asset.latestVersion', 'uploader'])
            ->orderBy('created_at')->orderBy('id')->paginate(15);

        return view('approvals.index', compact('versions'));
    }
}
