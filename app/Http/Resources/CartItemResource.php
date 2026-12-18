<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'productId' => $this->product_id,
            'variantId' => $this->variant_id,
            'name' => $this->product?->name,
            'imageUrl' => optional($this->product?->images->first())->url,
            'qty' => $this->qty,
            'priceSnapshot' => (float) $this->price_snapshot,
            'stock' => $this->product?->stock,
            'storeId' => $this->product?->store_id,
            'storeName' => $this->product?->store?->name,
        ];
    }
}
