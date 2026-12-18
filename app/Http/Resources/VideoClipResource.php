<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoClipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'storeId' => $this->store_id,
            'storeName' => $this->whenLoaded('store', fn () => $this->store?->name),
            'title' => $this->title,
            'videoUrl' => $this->absoluteUrl($this->video_url),
            'thumbnailUrl' => $this->absoluteUrl($this->thumbnail_url),
            'durationSeconds' => $this->duration_seconds,
            'status' => $this->status,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }

    private function absoluteUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, '/') ? url($path) : $path;
    }
}
