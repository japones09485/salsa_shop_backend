<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'productId' => $this->product_id,
            'url' => str_starts_with($this->url, '/') ? url($this->url) : $this->url,
            'sortOrder' => $this->sort_order,
            'isPrimary' => (bool) $this->is_primary,
        ];
    }
}
