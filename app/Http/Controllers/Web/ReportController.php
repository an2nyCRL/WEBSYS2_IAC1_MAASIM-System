<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetVersion;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', $this->report($request));
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->report($request);
        $filename = 'maasim-report-'.$report['from']->toDateString().'-to-'.$report['to']->toDateString().'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            $write = fn (array $row) => fputcsv($out, $row, ',', '"', '');

            $write(['Section', 'Name', 'Count']);
            $write(['Summary', 'Assets created', $report['stats']['total']]);
            $write(['Summary', 'File uploads', $report['stats']['uploads']]);
            $write(['Summary', 'Ready to share', $report['stats']['approved']]);
            $write(['Summary', 'Awaiting approval', $report['stats']['pending']]);
            $write(['Summary', 'Usage expired', $report['stats']['expired']]);
            $write(['Summary', 'Recorded downloads', $report['stats']['downloads']]);

            foreach (['Client' => 'byClient', 'Designer' => 'byDesigner', 'Project' => 'byProject'] as $section => $key) {
                foreach ($report[$key] as $row) {
                    $write([$section, $this->safeCell($row->label), $row->total]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Prefix cells that a spreadsheet could interpret as a formula.
     */
    private function safeCell(string $value): string
    {
        return preg_match('/^[\t\r\n]|^[\s\x00-\x1f\x7f]*[=+\-@＝＋－＠]/u', $value) === 1 ? "'".$value : $value;
    }

    private function report(Request $request): array
    {
        Gate::authorize('view-reports');
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : now()->subDays(89)->startOfDay();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }
        $user = $request->user();
        $assetFilter = fn ($q) => $q->visibleTo($user)->whereNull('assets.archived_at')->whereBetween('assets.created_at', [$from, $to]);
        $assets = Asset::query();
        $assetFilter($assets);
        $versionFilter = fn ($q) => $q->whereBetween('asset_versions.created_at', [$from, $to])
            ->whereHas('asset', fn ($assetsQuery) => $assetsQuery->visibleTo($user)->whereNull('assets.archived_at'));
        $stats = [
            'total' => (clone $assets)->count(),
            'approved' => (clone $assets)->available()->count(),
            'pending' => AssetVersion::query()->awaitingReviewFor($user)->whereBetween('asset_versions.created_at', [$from, $to])->count(),
            'uploads' => AssetVersion::query()->whereBetween('asset_versions.created_at', [$from, $to])
                ->whereHas('asset', fn ($q) => $q->visibleTo($user)->whereNull('assets.archived_at'))->count(),
            'expired' => (clone $assets)->whereHas('currentVersion', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))->count(),
            'downloads' => AssetActivity::query()->where('action', 'download')->whereBetween('created_at', [$from, $to])->whereHas('asset', fn ($q) => $q->visibleTo($user))->count(),
        ];
        $asBar = fn ($model) => (object) ['label' => $model->name, 'total' => $model->total];
        $byClient = Client::query()->visibleTo($user)->withCount(['assets as total' => $assetFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);
        $byDesigner = User::query()->whereHas('uploadedVersions', $versionFilter)
            ->withCount(['uploadedVersions as total' => $versionFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);
        $byProject = Project::query()->visibleTo($user)->withCount(['assets as total' => $assetFilter])->orderByDesc('total')->orderBy('name')->limit(10)->get()->map($asBar);

        return compact('stats', 'byClient', 'byDesigner', 'byProject', 'from', 'to');
    }
}
