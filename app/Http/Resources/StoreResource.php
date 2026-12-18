<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user('sanctum');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'avatarUrl' => $this->absoluteUrl($this->avatar_url),
            'bannerUrl' => $this->absoluteUrl($this->banner_url),
            'backgroundUrl' => $this->absoluteUrl($this->background_url),
            'themeColor' => $this->theme_color,
            'featuredCategory' => $this->featured_category,
            'wompiPublicKey' => $this->wompi_public_key,
            'wompiConfigured' => (bool) ($this->wompi_public_key && $this->wompi_integrity_secret && $this->wompi_events_secret),
            'description' => $this->description,
            'socialLinks' => $this->social_links ?: (object) [],
            'city' => $this->city,
            'department' => $this->department,
            'ratingAvg' => (float) $this->rating_avg,
            'shippingCostNational' => (float) $this->shipping_cost_national,
            'shippingCostInternational' => (float) $this->shipping_cost_international,
            'shippingInternationalNegotiable' => (bool) $this->shipping_international_negotiable,
            'canUploadVideos' => (bool) $this->can_upload_videos,
            'status' => $this->status,
            'productCount' => $this->when(isset($this->products_count), fn () => (int) $this->products_count),
            'followersCount' => $this->when(isset($this->follows_count), fn () => (int) $this->follows_count),
            'followedByMe' => $authUser
                ? $this->whenLoaded('follows', fn () => $this->follows->contains('user_id', $authUser->id), false)
                : false,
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
