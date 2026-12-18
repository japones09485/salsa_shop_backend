<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VideoClipResource;
use App\Models\VideoClip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class VideoClipController extends Controller
{
    private const MAX_VIDEO_KB = 40960; // ~40MB, generous ceiling for a ~1 minute clip

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = VideoClip::where('status', 'activo')->with('store')->latest();

        if ($storeId = $request->query('store')) {
            $query->where('store_id', $storeId);
        }

        return VideoClipResource::collection($query->get());
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $store = $user->store;

        if ($user->role === 'admin') {
            return VideoClipResource::collection(
                VideoClip::whereNull('store_id')->with('store')->latest()->get()
            );
        }

        abort_unless($store, 404, 'Todavía no tienes una tienda.');

        return VideoClipResource::collection(
            VideoClip::where('store_id', $store->id)->with('store')->latest()->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $user->store;

        $asStore = $user->role !== 'admin';

        if ($asStore) {
            abort_unless($store, 422, 'Necesitas una tienda antes de subir videos.');
            abort_unless($store->can_upload_videos, 403, 'Tu tienda todavía no tiene habilitada la carga de videos.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:' . self::MAX_VIDEO_KB],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        $path = $request->file('video')->store('videos', 'public');

        $clip = VideoClip::create([
            'store_id' => $asStore ? $store->id : null,
            'uploaded_by_user_id' => $user->id,
            'title' => $data['title'],
            'video_url' => Storage::url($path),
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'status' => 'activo',
        ]);

        return (new VideoClipResource($clip->load('store')))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, VideoClip $video): JsonResponse
    {
        $user = $request->user();

        $ownsAsStore = $user->store_id !== null && $user->store_id === $video->store_id;
        abort_unless($user->role === 'admin' || $ownsAsStore, 403);

        $this->deleteStoredFile($video->video_url);
        $video->delete();

        return response()->json(['message' => 'Video eliminado.']);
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
