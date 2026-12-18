<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductRequest;
use App\Http\Resources\ProductImageResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private const MAX_IMAGES = 3;

    public function index(Request $request): AnonymousResourceCollection
    {
        $authUserId = $request->user('sanctum')?->id;

        $query = Product::query()
            ->where('status', 'publicado')
            ->withCount('favorites')
            ->with(['images', 'variants', 'genre', 'store'])
            ->with(['favorites' => fn ($inner) => $authUserId ? $inner->where('user_id', $authUserId) : $inner->whereRaw('1 = 0')]);

        if ($search = $request->query('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category')) {
            $query->where('category_id', $categoryId);
        }

        if ($categoryType = $request->query('category_type')) {
            $query->whereHas('category', fn ($inner) => $inner->where('type', $categoryType));
        }

        if ($genreId = $request->query('genre')) {
            $query->where('genre_id', $genreId);
        }

        if ($storeId = $request->query('store')) {
            $query->where('store_id', $storeId);
        }

        if ($yearMin = $request->query('year_min')) {
            $query->where('release_year', '>=', $yearMin);
        }

        if ($yearMax = $request->query('year_max')) {
            $query->where('release_year', '<=', $yearMax);
        }

        $sort = (string) $request->query('sort', '-created_at');
        $column = ltrim($sort, '-');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        if (in_array($column, ['price', 'created_at', 'name', 'release_year'], true)) {
            $query->orderBy($column, $direction);
        }

        return ProductResource::collection($query->paginate(24));
    }

    public function featured(): AnonymousResourceCollection
    {
        $products = Product::where('status', 'publicado')
            ->where('is_featured', true)
            ->with(['images', 'variants', 'genre', 'store'])
            ->latest()
            ->take(12)
            ->get();

        return ProductResource::collection($products);
    }

    public function show(Request $request, Product $product): ProductResource
    {
        $viewer = $request->user('sanctum');
        $isOwnerOrAdmin = $viewer && ($viewer->role === 'admin' || $viewer->store_id === $product->store_id);
        abort_unless($product->status === 'publicado' || $isOwnerOrAdmin, 404);

        $authUserId = $viewer?->id;

        $product->loadCount(['reviews', 'favorites'])->loadAvg('reviews', 'rating');
        $product->load(['images', 'variants', 'genre', 'store']);
        $product->load(['favorites' => fn ($inner) => $authUserId ? $inner->where('user_id', $authUserId) : $inner->whereRaw('1 = 0')]);

        return new ProductResource($product);
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $store = $request->user()->store;
        abort_unless($store, 404, 'Todavía no tienes una tienda.');

        $query = Product::where('store_id', $store->id)
            ->with(['images', 'variants', 'genre', 'store'])
            ->latest();

        if ($search = $request->query('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryType = $request->query('category_type')) {
            $query->whereHas('category', fn ($inner) => $inner->where('type', $categoryType));
        }

        return ProductResource::collection($query->paginate(24));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $store = $request->user()->store;
        abort_unless($store, 422, 'Necesitas una tienda antes de crear productos.');

        $product = Product::create([
            ...$request->validated(),
            'store_id' => $store->id,
            'status' => 'pendiente',
        ]);

        return (new ProductResource($product->load(['images', 'variants', 'genre', 'store'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $this->authorizeTeamOrAdmin($request, $product);

        $product->update($request->validated());

        return new ProductResource($product->load(['images', 'variants', 'genre', 'store']));
    }

    public function updateStatus(Request $request, Product $product): ProductResource
    {
        $this->authorizeTeamOrAdmin($request, $product);

        $data = $request->validate(['status' => ['required', 'in:publicado,oculto']]);

        $product->update(['status' => $data['status']]);

        return new ProductResource($product->load(['images', 'variants', 'genre', 'store']));
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorizeTeamOrAdmin($request, $product);

        $product->delete();

        return response()->json(['message' => 'Producto eliminado.']);
    }

    public function storeImages(Request $request, Product $product): AnonymousResourceCollection
    {
        $this->authorizeTeamOrAdmin($request, $product);

        $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['image', 'max:4096'],
        ]);

        $nextOrder = $product->images()->count();
        $incoming = count($request->file('images'));

        abort_if(
            $nextOrder + $incoming > self::MAX_IMAGES,
            422,
            'Cada producto puede tener máximo ' . self::MAX_IMAGES . ' fotos.'
        );

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store('products', 'public');
            $product->images()->create([
                'url' => Storage::url($path),
                'sort_order' => $nextOrder + $index,
            ]);
        }

        return ProductImageResource::collection($product->images()->get());
    }

    public function replaceImage(Request $request, Product $product, ProductImage $image): ProductImageResource
    {
        $this->authorizeTeamOrAdmin($request, $product);
        abort_unless($image->product_id === $product->id, 404);

        $request->validate(['image' => ['required', 'image', 'max:4096']]);

        $this->deleteStoredFile($image->url);
        $path = $request->file('image')->store('products', 'public');
        $image->update(['url' => Storage::url($path)]);

        return new ProductImageResource($image);
    }

    public function setPrimaryImage(Request $request, Product $product, ProductImage $image): AnonymousResourceCollection
    {
        $this->authorizeTeamOrAdmin($request, $product);
        abort_unless($image->product_id === $product->id, 404);

        $product->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return ProductImageResource::collection($product->images()->get());
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image): AnonymousResourceCollection
    {
        $this->authorizeTeamOrAdmin($request, $product);
        abort_unless($image->product_id === $product->id, 404);

        $wasPrimary = (bool) $image->is_primary;
        $this->deleteStoredFile($image->url);
        $image->delete();

        if ($wasPrimary) {
            $product->images()->first()?->update(['is_primary' => true]);
        }

        return ProductImageResource::collection($product->images()->get());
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

    private function authorizeTeamOrAdmin(Request $request, Product $product): void
    {
        $user = $request->user();

        abort_unless($user->role === 'admin' || $user->store_id === $product->store_id, 403);
    }
}
