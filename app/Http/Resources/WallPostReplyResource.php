<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WallPostReplyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user('sanctum');

        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'userName' => $this->whenLoaded('user', fn () => $this->user?->name),
            'body' => $this->body,
            'createdAt' => $this->created_at?->toIso8601String(),
            'canDelete' => $authUser && ($authUser->id === $this->user_id || $authUser->role === 'admin'),
        ];
    }
}
