<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StoreResource;
use App\Http\Resources\TrackResource;
use App\Http\Resources\UserResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Track;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function createStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'theme_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:6'],
        ]);

        $store = DB::transaction(function () use ($data) {
            $store = Store::create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
                'city' => $data['city'],
                'department' => $data['department'],
                'theme_color' => $data['theme_color'] ?? null,
                'status' => 'activa',
            ]);

            User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password_hash' => $data['owner_password'],
                'role' => 'vendedor',
                'store_id' => $store->id,
                'store_role' => 'propietario',
                'provider' => 'local',
                'status' => 'activo',
            ]);

            return $store;
        });

        return (new StoreResource($store))->response()->setStatusCode(201);
    }

    public function storeUsers(Store $store): AnonymousResourceCollection
    {
        return UserResource::collection(
            $store->users()->orderByDesc('store_role')->orderBy('name')->get()
        );
    }

    public function createStoreUser(Request $request, Store $store): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'store_role' => ['required', 'in:propietario,colaborador'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'role' => 'vendedor',
            'store_id' => $store->id,
            'store_role' => $data['store_role'],
            'provider' => 'local',
            'status' => 'activo',
        ]);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function updateStoreUser(Request $request, Store $store, User $user): UserResource
    {
        abort_unless($user->store_id === $store->id, 404);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'store_role' => ['sometimes', 'required', 'in:propietario,colaborador'],
        ]);

        if (! empty($data['password'])) {
            $user->password_hash = $data['password'];
        }
        unset($data['password']);

        $user->fill($data)->save();

        return new UserResource($user);
    }

    public function removeStoreUser(Store $store, User $user): JsonResponse
    {
        abort_unless($user->store_id === $store->id, 404);

        $user->forceFill(['store_id' => null, 'store_role' => null, 'role' => 'cliente'])->save();

        return response()->json(['message' => 'Usuario eliminado de la tienda.']);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tienda';
        $slug = $base;
        $suffix = 1;

        while (Store::where('slug', $slug)->exists()) {
            $slug = "{$base}-" . ++$suffix;
        }

        return $slug;
    }

    public function pendingSellers(): AnonymousResourceCollection
    {
        return StoreResource::collection(Store::where('status', 'pendiente')->oldest()->get());
    }

    public function approveSeller(Request $request, Store $store): StoreResource
    {
        $data = $request->validate(['approved' => ['required', 'boolean']]);

        $store->update(['status' => $data['approved'] ? 'activa' : 'rechazada']);

        return new StoreResource($store);
    }

    public function sellers(Request $request): AnonymousResourceCollection
    {
        $query = Store::query()->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return StoreResource::collection($query->get());
    }

    public function updateSellerStatus(Request $request, Store $store): StoreResource
    {
        $data = $request->validate(['status' => ['required', 'in:pendiente,activa,rechazada,suspendida']]);

        $store->update(['status' => $data['status']]);

        return new StoreResource($store);
    }

    public function updateStoreVideoAccess(Request $request, Store $store): StoreResource
    {
        $data = $request->validate(['can_upload_videos' => ['required', 'boolean']]);

        $store->update(['can_upload_videos' => $data['can_upload_videos']]);

        return new StoreResource($store);
    }

    public function pendingProducts(): AnonymousResourceCollection
    {
        $products = Product::where('status', 'pendiente')
            ->with(['images', 'variants', 'genre', 'store'])
            ->oldest()
            ->get();

        return ProductResource::collection($products);
    }

    public function moderateProduct(Request $request, Product $product): ProductResource
    {
        $data = $request->validate(['approved' => ['required', 'boolean']]);

        $product->update(['status' => $data['approved'] ? 'publicado' : 'oculto']);

        return new ProductResource($product->load(['images', 'variants', 'genre', 'store']));
    }

    public function allProducts(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['images', 'variants', 'genre', 'store'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($categoryType = $request->query('category_type')) {
            $query->whereHas('category', fn ($inner) => $inner->where('type', $categoryType));
        }

        if ($search = $request->query('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return ProductResource::collection($query->paginate(24));
    }

    public function createProduct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'artist' => ['nullable', 'string', 'max:190'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'label' => ['nullable', 'string', 'max:190'],
            'youtube_url' => [
                'nullable', 'string', 'max:255',
                'regex:#^https?://(www\.)?(youtube\.com/(watch\?v=|embed/|shorts/)|youtu\.be/)[\w-]{11}#i',
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'genre_id' => ['nullable', 'exists:genres,id'],
            'type' => ['required', 'in:fisico,digital,boleta'],
            'condition' => ['nullable', 'in:nuevo,casi_nuevo,muy_bueno_plus,muy_bueno,bueno,regular'],
        ]);

        $product = Product::create([...$data, 'status' => 'publicado']);

        return (new ProductResource($product->load(['images', 'variants', 'genre', 'store'])))
            ->response()
            ->setStatusCode(201);
    }

    public function updateProductStatus(Request $request, Product $product): ProductResource
    {
        $data = $request->validate(['status' => ['required', 'in:borrador,pendiente,publicado,oculto']]);

        $product->update(['status' => $data['status']]);

        return new ProductResource($product->load(['images', 'variants', 'genre', 'store']));
    }

    public function orders(Request $request): AnonymousResourceCollection
    {
        $query = Order::with(['user', 'store'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return OrderResource::collection($query->paginate(20));
    }

    public function orderShow(Order $order): OrderResource
    {
        return new OrderResource($order->load(['user', 'store', 'address', 'items.product', 'payment']));
    }

    public function users(Request $request): AnonymousResourceCollection
    {
        $query = User::query()->latest();

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return UserResource::collection($query->paginate(20));
    }

    public function updateUserStatus(Request $request, User $user): UserResource
    {
        $data = $request->validate(['status' => ['required', 'in:activo,suspendido']]);

        abort_if($user->id === $request->user()->id, 422, 'No puedes cambiar tu propio estado.');

        $user->update(['status' => $data['status']]);

        return new UserResource($user);
    }

    public function impersonate(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();

        abort_if($user->id === $admin->id, 422, 'Ya tienes sesión como tú mismo.');
        abort_if($user->role === 'admin', 422, 'No puedes entrar como otro administrador.');

        \Illuminate\Support\Facades\Log::info('Admin impersonation', [
            'admin_id' => $admin->id,
            'admin_email' => $admin->email,
            'target_user_id' => $user->id,
            'target_email' => $user->email,
            'at' => now()->toIso8601String(),
        ]);

        $token = $user->createToken('impersonated-by-admin-' . $admin->id)->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function summary(): JsonResponse
    {
        return response()->json([
            'pendingStores' => Store::where('status', 'pendiente')->count(),
            'activeStores' => Store::where('status', 'activa')->count(),
            'pendingProducts' => Product::where('status', 'pendiente')->count(),
            'publishedProducts' => Product::where('status', 'publicado')->count(),
            'totalOrders' => Order::count(),
            'paidOrdersTotal' => (float) Order::where('status', 'pagado')->sum('total'),
            'totalUsers' => User::count(),
            'suspendedUsers' => User::where('status', 'suspendido')->count(),
        ]);
    }

    public function archivedTracks(): AnonymousResourceCollection
    {
        $tracks = Track::where('status', 'archivado')->with('store')->latest()->get();

        return TrackResource::collection($tracks);
    }

    public function restoreTrack(Track $track): TrackResource
    {
        abort_unless($track->status === 'archivado', 422, 'Esta canción no está archivada.');

        $updates = ['status' => 'activo'];

        if ($track->backup_file_path && Storage::disk('local')->exists($track->backup_file_path)) {
            $newPath = 'tracks/' . basename($track->backup_file_path);
            Storage::disk('public')->put($newPath, Storage::disk('local')->get($track->backup_file_path));
            Storage::disk('local')->delete($track->backup_file_path);
            $updates['file_url'] = Storage::url($newPath);
            $updates['backup_file_path'] = null;
        }

        if ($track->backup_image_path && Storage::disk('local')->exists($track->backup_image_path)) {
            $newPath = 'tracks/covers/' . basename($track->backup_image_path);
            Storage::disk('public')->put($newPath, Storage::disk('local')->get($track->backup_image_path));
            Storage::disk('local')->delete($track->backup_image_path);
            $updates['image_url'] = Storage::url($newPath);
            $updates['backup_image_path'] = null;
        }

        $track->update($updates);

        return new TrackResource($track->load('store'));
    }
}
