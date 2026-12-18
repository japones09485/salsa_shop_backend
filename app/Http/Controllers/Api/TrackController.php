<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrackResource;
use App\Models\Track;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class TrackController extends Controller
{
    private const STORE_TRACK_LIMIT = 10;

    public function index(): AnonymousResourceCollection
    {
        $tracks = Track::where('status', 'activo')->with('store')->latest()->get();

        return TrackResource::collection($tracks);
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $store = $request->user()->store;
        abort_unless($store, 404, 'Todavía no tienes una tienda.');

        $tracks = Track::where('store_id', $store->id)->where('status', 'activo')->latest()->get();

        return TrackResource::collection($tracks);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $store = $user->store;

        abort_unless($isAdmin || $store, 422, 'Necesitas una tienda antes de subir canciones.');

        if (! $isAdmin) {
            $count = Track::where('store_id', $store->id)->where('status', 'activo')->count();
            abort_if(
                $count >= self::STORE_TRACK_LIMIT,
                422,
                'Ya alcanzaste el máximo de ' . self::STORE_TRACK_LIMIT . ' canciones. Quita una para subir otra.'
            );
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'artist' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            // Validated by extension, not sniffed MIME type: real-world MP3s (with ID3
            // tags, exported by different encoders) often get sniffed as an unexpected
            // content-type and fail Laravel's `mimes` rule even though they're valid.
            'audio' => [
                'required',
                'file',
                'max:15360',
                function (string $attribute, $value, \Closure $fail): void {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'mpga'], true)) {
                        $fail('El audio debe ser mp3, wav, m4a u ogg.');
                    }
                },
            ],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $audioPath = $request->file('audio')->store('tracks', 'public');
        $imagePath = $request->hasFile('image') ? $request->file('image')->store('tracks/covers', 'public') : null;

        $track = Track::create([
            'store_id' => $isAdmin ? null : $store->id,
            'uploaded_by_user_id' => $user->id,
            'title' => $data['title'],
            'artist' => $data['artist'] ?? null,
            'description' => $data['description'] ?? null,
            'file_url' => Storage::url($audioPath),
            'image_url' => $imagePath ? Storage::url($imagePath) : null,
            'status' => 'activo',
        ]);

        return (new TrackResource($track->load('store')))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, Track $track): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $ownsStoreTrack = $track->store_id !== null && $user->store_id === $track->store_id && $user->isStoreOwner();

        abort_unless($isAdmin || $ownsStoreTrack, 403);
        abort_if($track->status === 'archivado', 422, 'Esta canción ya fue quitada.');

        $this->archive($track);

        return response()->json(['message' => 'La canción se quitó de tu lista activa.']);
    }

    private function archive(Track $track): void
    {
        $updates = ['status' => 'archivado'];

        if ($track->file_url) {
            $updates['backup_file_path'] = $this->moveToBackup($track->file_url, 'tracks-backup');
            $updates['file_url'] = null;
        }

        if ($track->image_url) {
            $updates['backup_image_path'] = $this->moveToBackup($track->image_url, 'tracks-backup/covers');
            $updates['image_url'] = null;
        }

        $track->update($updates);
    }

    private function moveToBackup(string $publicUrl, string $backupDir): ?string
    {
        $path = ltrim(parse_url($publicUrl, PHP_URL_PATH) ?: '', '/');
        $path = preg_replace('#^storage/#', '', $path);

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $newPath = $backupDir . '/' . basename($path);
        Storage::disk('local')->put($newPath, Storage::disk('public')->get($path));
        Storage::disk('public')->delete($path);

        return $newPath;
    }
}
