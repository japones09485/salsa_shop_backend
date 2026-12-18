<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WallPostReplyResource;
use App\Http\Resources\WallPostResource;
use App\Models\WallPost;
use App\Models\WallPostLike;
use App\Models\WallPostReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class WallController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = WallPost::with(['user', 'replies.user', 'likes'])
            ->withCount('likes')
            ->latest();

        if ($userId = $request->query('user')) {
            $query->where('user_id', $userId);
        }

        return WallPostResource::collection($query->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('wall', 'public');
            $imageUrl = Storage::url($path);
        }

        $post = WallPost::create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'image_url' => $imageUrl,
        ]);

        $post->loadCount('likes')->load(['user', 'replies.user', 'likes']);

        return (new WallPostResource($post))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, WallPost $post): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->id === $post->user_id || $user->role === 'admin', 403);

        $this->deleteStoredFile($post->image_url);
        $post->delete();

        return response()->json(['message' => 'Publicación eliminada.']);
    }

    public function toggleLike(Request $request, WallPost $post): JsonResponse
    {
        $user = $request->user();

        $existing = WallPostLike::where('wall_post_id', $post->id)->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();
        } else {
            WallPostLike::create(['wall_post_id' => $post->id, 'user_id' => $user->id]);
        }

        return response()->json([
            'likesCount' => $post->likes()->count(),
            'likedByMe' => ! $existing,
        ]);
    }

    public function storeReply(Request $request, WallPost $post): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);

        $reply = WallPostReply::create([
            'wall_post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $reply->load('user');

        return (new WallPostReplyResource($reply))->response()->setStatusCode(201);
    }

    public function destroyReply(Request $request, WallPostReply $reply): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->id === $reply->user_id || $user->role === 'admin', 403);

        $reply->delete();

        return response()->json(['message' => 'Respuesta eliminada.']);
    }

    private function deleteStoredFile(?string $url): void
    {
        if (! $url) {
            return;
        }

        $path = ltrim(parse_url($url, PHP_URL_PATH) ?: '', '/');
        $path = preg_replace('#^storage/#', '', $path);

        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
