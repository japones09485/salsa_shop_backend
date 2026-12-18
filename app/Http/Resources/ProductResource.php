<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user('sanctum');

        return [
            'id' => $this->id,
            'storeId' => $this->store_id,
            'storeName' => $this->whenLoaded('store', fn () => $this->store?->name),
            'storeSlug' => $this->whenLoaded('store', fn () => $this->store?->slug),
            'storeAvatarUrl' => $this->whenLoaded('store', fn () => $this->absoluteUrl($this->store?->avatar_url)),
            'storeShippingCostNational' => $this->whenLoaded('store', fn () => $this->store ? (float) $this->store->shipping_cost_national : null),
            'storeShippingCostInternational' => $this->whenLoaded('store', fn () => $this->store ? (float) $this->store->shipping_cost_international : null),
            'storeShippingInternationalNegotiable' => $this->whenLoaded('store', fn () => $this->store ? (bool) $this->store->shipping_international_negotiable : null),
            'categoryId' => $this->category_id,
            'genreId' => $this->genre_id,
            'genreName' => $this->whenLoaded('genre', fn () => $this->genre?->name),
            'name' => $this->name,
            'description' => $this->description,
            'artist' => $this->artist,
            'releaseYear' => $this->release_year,
            'label' => $this->label,
            'youtubeUrl' => $this->youtube_url,
            'price' => (float) $this->price,
            'stock' => $this->stock,
            'shippingCostNational' => $this->shipping_cost_national !== null ? (float) $this->shipping_cost_national : null,
            'shippingCostInternational' => $this->shipping_cost_international !== null ? (float) $this->shipping_cost_international : null,
            'type' => $this->type,
            'condition' => $this->condition,
            'status' => $this->status,
            'isFeatured' => (bool) $this->is_featured,
            'reviewsCount' => $this->when(isset($this->reviews_count), fn () => (int) $this->reviews_count),
            'reviewsAvg' => $this->when(
                isset($this->reviews_avg_rating),
                fn () => $this->reviews_avg_rating !== null ? round((float) $this->reviews_avg_rating, 2) : null,
            ),
            'favoritesCount' => $this->when(isset($this->favorites_count), fn () => (int) $this->favorites_count),
            'favoritedByMe' => $authUser
                ? $this->whenLoaded('favorites', fn () => $this->favorites->contains('user_id', $authUser->id), false)
                : false,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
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
