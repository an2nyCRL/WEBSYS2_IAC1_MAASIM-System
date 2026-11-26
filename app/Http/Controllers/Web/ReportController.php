<?php

namespace App\Http\Controllers\Web;

use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-reports');
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : now()->subDays(90)->startOfDay();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }
        $user = $request->user();
        $assetFilter = fn ($q) => $q->visibleTo($user)->whereNull('assets.archived_at')->whereBetween('assets.created_at', [$from, $to]);
        $assets = Asset::query();
        $assetFilter($assets);
        $stats = [
            'total' => (clone $assets)->count(),
            'approved' => (clone $assets)->available()->count(),
            'pending' => (clone $assets)->whereHas('latestVersion', fn ($q) => $q->where('status', AssetStatus::Pending->value))->count(),
            'expired' => (clone $assets)->whereHas('currentVersion', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))->count(),
            'downloads' => AssetActivity::query()->where('action', 'download')->whereBetween('created_at', [$from, $to])->whereHas('asset', fn ($q) => $q->visibleTo($user))->count(),
        ];
        $asBar = fn ($model) => (object) ['label' => $model->name, 'total' => $model->total];
        $byClient = Client::query()->visibleTo($user)->withCount(['assets as total' => $assetFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);
        $byDesigner = User::query()->whereHas('assets', $assetFilter)->withCount(['assets as total' => $assetFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);
        $byProject = Project::query()->visibleTo($user)->withCount(['assets as total' => $assetFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);

        return view('reports.index', compact('stats', 'byClient', 'byDesigner', 'byProject', 'from', 'to'));
    }
}
