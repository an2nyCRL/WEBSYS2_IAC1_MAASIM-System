<?php

namespace App\Http\Controllers\Web;

use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetActivity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        if ($user->isApiDeveloper()) {
            $permittedBrands = $user->brands()->with('client')->orderBy('name')->orderBy('brands.id')->get();
            $tokenStats = [
                'active' => $user->tokens()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(),
                'expired' => $user->tokens()->whereNotNull('expires_at')->where('expires_at', '<=', now())->count(),
            ];

            return view('dashboard-integration', compact('permittedBrands', 'tokenStats'));
        }

        $base = Asset::query()->visibleTo($user)->whereNull('archived_at');
        $stats = [
            'total' => (clone $base)->count(),
            'approved' => (clone $base)->available()->count(),
            'pending' => $user->isInternal()
                ? (clone $base)->whereHas('latestVersion', fn ($query) => $query->where('status', AssetStatus::Pending->value))->count()
                : 0,
            'expired' => $user->isInternal()
                ? (clone $base)->whereHas('currentVersion', fn ($query) => $query->whereNotNull('expires_at')->where('expires_at', '<=', now()))->count()
                : 0,
        ];
        $recentAssets = (clone $base)->with(['client', 'project.brand', 'designer', 'tags', 'currentVersion', 'latestVersion'])
            ->orderByDesc('updated_at')->orderByDesc('id')->limit(6)->get();
        $activity = AssetActivity::query()->whereHas('asset', fn ($query) => $query->visibleTo($user));
        if (! $user->isInternal()) {
            $activity->where('user_id', $user->id)->where('action', 'download');
        }
        $recentActivity = $activity->with(['asset', 'user'])->latest('id')->limit(8)->get();

        return view('dashboard', compact('stats', 'recentAssets', 'recentActivity'));
    }
}