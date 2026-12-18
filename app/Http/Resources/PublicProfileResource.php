<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'memberSince' => $this->created_at?->toIso8601String(),
            'isSeller' => $this->role === 'vendedor',
            'storeName' => $this->whenLoaded('store', fn () => $this->store?->name),
            'storeSlug' => $this->whenLoaded('store', fn () => $this->store?->slug),
            'reviewsCount' => $this->when(isset($this->reviews_count), fn () => (int) $this->reviews_count),
            'wallPostsCount' => $this->when(isset($this->wall_posts_count), fn () => (int) $this->wall_posts_count),
        ];
    }
}
