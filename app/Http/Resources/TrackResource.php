<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist,
            'description' => $this->description,
            'fileUrl' => $this->absoluteUrl($this->file_url),
            'imageUrl' => $this->absoluteUrl($this->image_url),
            'status' => $this->status,
            'storeId' => $this->store_id,
            'storeName' => $this->whenLoaded('store', fn () => $this->store?->name ?? 'Supervinyl', 'Supervinyl'),
            'storeAvatarUrl' => $this->whenLoaded('store', fn () => $this->absoluteUrl($this->store?->avatar_url)),
            'createdAt' => $this->created_at,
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
