<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WallPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user('sanctum');

        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'userName' => $this->whenLoaded('user', fn () => $this->user?->name),
            'body' => $this->body,
            'imageUrl' => $this->absoluteUrl($this->image_url),
            'likesCount' => $this->when(isset($this->likes_count), fn () => (int) $this->likes_count),
            'likedByMe' => $authUser
                ? $this->whenLoaded('likes', fn () => $this->likes->contains('user_id', $authUser->id), false)
                : false,
            'replies' => WallPostReplyResource::collection($this->whenLoaded('replies')),
            'createdAt' => $this->created_at?->toIso8601String(),
            'canDelete' => $authUser && ($authUser->id === $this->user_id || $authUser->role === 'admin'),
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
