<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'orderId' => $this->order_id,
            'productId' => $this->product_id,
            'variantId' => $this->variant_id,
            'productName' => $this->product?->name,
            'qty' => $this->qty,
            'unitPrice' => (float) $this->unit_price,
        ];
    }
}
