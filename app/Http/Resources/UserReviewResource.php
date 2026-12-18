<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'productId' => $this->product_id,
            'productName' => $this->whenLoaded('product', fn () => $this->product?->name),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
