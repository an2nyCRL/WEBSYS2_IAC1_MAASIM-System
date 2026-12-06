<?php

namespace App\Http\Controllers\Web;

use App\Support\MediaStorage;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadVersionRequest;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Services\AssetWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetVersionController extends Controller
{
    public function store(UploadVersionRequest $request, Asset $asset, AssetWorkflow $workflow): RedirectResponse
    {
        $workflow->uploadVersion($request->user(), $asset, $request->validated(), $request->file('file'));

        return redirect()->route('assets.show', $asset)->with('success', $request->boolean('submit_for_review')
            ? 'New version submitted for review. The published file changes only after approval.'
            : 'New version saved as a draft. Submit it for review when it is ready.');
    }

    public function submit(Request $request, AssetVersion $version, AssetWorkflow $workflow): RedirectResponse
    {
        $workflow->submit($request->user(), $version);

        return redirect()->route('assets.show', $version->asset_id)->with('success', 'Version submitted for review.');
    }

    public function approve(Request $request, AssetVersion $version, AssetWorkflow $workflow): RedirectResponse
    {
        $workflow->approve($request->user(), $version);

        return redirect()->route('assets.show', $version->asset_id)->with('success', 'Version approved and published to the assigned brand.');
    }

    public function reject(Request $request, AssetVersion $version, AssetWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('review', $version->asset);
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:2000']]);
        $workflow->reject($request->user(), $version, $data['rejection_reason']);

        return redirect()->route('assets.show', $version->asset_id)->with('success', 'Version returned to the designer with your feedback.');
    }

    public function preview(AssetVersion $version): StreamedResponse
    {
        Gate::authorize('view', $version);
        abort_unless(MediaStorage::exists($version->file_path), 404, 'This file is unavailable.');

        return MediaStorage::disk()->response($version->file_path, null, [
            'Content-Type' => $version->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
