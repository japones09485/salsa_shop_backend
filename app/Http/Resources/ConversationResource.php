<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user();
        $isSeller = $authUser && $authUser->store_id === $this->store_id;

        return [
            'id' => $this->id,
            'storeId' => $this->store_id,
            'storeName' => $this->whenLoaded('store', fn () => $this->store?->name),
            'storeAvatarUrl' => $this->whenLoaded('store', fn () => $this->absoluteUrl($this->store?->avatar_url)),
            'buyerId' => $this->buyer_id,
            'buyerName' => $this->whenLoaded('buyer', fn () => $this->buyer?->name),
            'productId' => $this->product_id,
            'productName' => $this->whenLoaded('product', fn () => $this->product?->name),
            'otherPartyName' => $isSeller
                ? $this->whenLoaded('buyer', fn () => $this->buyer?->name)
                : $this->whenLoaded('store', fn () => $this->store?->name),
            'lastMessage' => $this->whenLoaded('lastMessage', fn () => $this->lastMessage?->body),
            'lastMessageAt' => $this->last_message_at?->toIso8601String(),
            'unreadCount' => $this->when(isset($this->unread_count), fn () => (int) $this->unread_count),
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
