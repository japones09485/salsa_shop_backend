<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user('sanctum') ?? $request->user();

        return [
            'id' => $this->id,
            'senderId' => $this->sender_user_id,
            'senderName' => $this->whenLoaded('sender', fn () => $this->sender?->name),
            'body' => $this->body,
            'isMine' => $authUser && $authUser->id === $this->sender_user_id,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
