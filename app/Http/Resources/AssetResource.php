<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $version = $this->currentVersion;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'alt_text' => $this->alt_text,
            'client' => [
                'id' => $this->project->client->id,
                'name' => $this->project->client->name,
            ],
            'brand' => [
                'id' => $this->project->brand?->id,
                'name' => $this->project->brand?->name,
            ],
            'project' => [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ],
            'tags' => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'type' => $tag->type,
            ])->values(),
            'version' => [
                'id' => $version?->id,
                'number' => $version?->version,
                'filename' => $version?->original_name,
                'file_type' => $version?->file_type,
                'mime_type' => $version?->mime_type,
                'size_bytes' => $version?->file_size,
                'approved_at' => $version?->approved_at?->toIso8601String(),
                'expires_at' => $version?->expires_at?->toIso8601String(),
                'usage_rights' => $version?->usage_rights,
            ],
            'download_url' => route('api.assets.download', $this->id),
        ];
    }
}
