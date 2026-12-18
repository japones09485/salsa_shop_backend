<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stores\StoreRequest;
use App\Http\Resources\StoreResource;
use App\Http\Resources\UserResource;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class StoreController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $authUserId = $request->user('sanctum')?->id;

        $stores = Store::where('status', 'activa')
            ->withCount(['products' => fn ($query) => $query->where('status', 'publicado'), 'follows'])
            ->with(['follows' => fn ($inner) => $authUserId ? $inner->where('user_id', $authUserId) : $inner->whereRaw('1 = 0')])
            ->orderByDesc('rating_avg')
            ->orderByDesc('created_at')
            ->get();

        return StoreResource::collection($stores);
    }

    public function mine(Request $request): StoreResource|JsonResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return response()->json(['message' => 'Todavía no perteneces a ninguna tienda.'], 404);
        }

        return new StoreResource($store);
    }

    public function update(StoreRequest $request, Store $store): StoreResource
    {
        $this->authorizeOwner($request, $store);

        $store->update($request->validated());

        return new StoreResource($store);
    }

    public function show(Request $request, string $slug): StoreResource
    {
        $authUserId = $request->user('sanctum')?->id;

        $store = Store::where('slug', $slug)->where('status', 'activa')
            ->withCount(['products' => fn ($query) => $query->where('status', 'publicado'), 'follows'])
            ->with(['follows' => fn ($inner) => $authUserId ? $inner->where('user_id', $authUserId) : $inner->whereRaw('1 = 0')])
            ->firstOrFail();

        return new StoreResource($store);
    }

    public function updateWompiSettings(Request $request, Store $store): StoreResource
    {
        $this->authorizeOwner($request, $store);

        $data = $request->validate([
            'wompi_public_key' => ['required', 'string', 'max:255'],
            'wompi_integrity_secret' => ['required', 'string', 'max:255'],
            'wompi_events_secret' => ['required', 'string', 'max:255'],
        ]);

        $store->update($data);

        return new StoreResource($store);
    }

    public function uploadAvatar(Request $request, Store $store): StoreResource
    {
        $this->authorizeOwner($request, $store);

        $request->validate(['avatar' => ['required', 'image', 'max:2048']]);

        $this->deleteStoredFile($store->avatar_url);
        $path = $request->file('avatar')->store('stores', 'public');
        $store->update(['avatar_url' => Storage::url($path)]);

        return new StoreResource($store);
    }

    public function uploadBanner(Request $request, Store $store): StoreResource
    {
        $this->authorizeOwner($request, $store);

        $request->validate(['banner' => ['required', 'image', 'max:4096']]);

        $this->deleteStoredFile($store->banner_url);
        $path = $request->file('banner')->store('stores', 'public');
        $store->update(['banner_url' => Storage::url($path)]);

        return new StoreResource($store);
    }

    public function uploadBackground(Request $request, Store $store): StoreResource
    {
        $this->authorizeOwner($request, $store);

        $request->validate(['background' => ['required', 'image', 'max:4096']]);

        $this->deleteStoredFile($store->background_url);
        $path = $request->file('background')->store('stores', 'public');
        $store->update(['background_url' => Storage::url($path)]);

        return new StoreResource($store);
    }

    public function collaborators(Request $request, Store $store): AnonymousResourceCollection
    {
        $this->authorizeOwner($request, $store);

        return UserResource::collection($store->users()->where('store_role', 'colaborador')->orderBy('name')->get());
    }

    public function addCollaborator(Request $request, Store $store): JsonResponse
    {
        $this->authorizeOwner($request, $store);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $collaborator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'role' => 'vendedor',
            'store_id' => $store->id,
            'store_role' => 'colaborador',
            'provider' => 'local',
            'status' => 'activo',
        ]);

        return (new UserResource($collaborator))->response()->setStatusCode(201);
    }

    public function removeCollaborator(Request $request, Store $store, User $user): JsonResponse
    {
        $this->authorizeOwner($request, $store);

        abort_unless($user->store_id === $store->id, 404);
        abort_if($user->store_role === 'propietario', 422, 'No puedes quitar al propietario de la tienda.');

        $user->forceFill(['store_id' => null, 'store_role' => null, 'role' => 'cliente'])->save();

        return response()->json(['message' => 'Colaborador eliminado de la tienda.']);
    }

    private function authorizeOwner(Request $request, Store $store): void
    {
        abort_unless(
            $request->user()->store_id === $store->id && $request->user()->isStoreOwner(),
            403,
            'Solo el propietario de la tienda puede hacer esto.'
        );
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
