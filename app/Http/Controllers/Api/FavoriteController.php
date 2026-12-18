<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StoreResource;
use App\Models\Product;
use App\Models\ProductFavorite;
use App\Models\Store;
use App\Models\StoreFollow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function myProducts(Request $request): AnonymousResourceCollection
    {
        $productIds = ProductFavorite::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->pluck('product_id');

        $products = Product::whereIn('id', $productIds)
            ->where('status', 'publicado')
            ->with(['images', 'variants', 'genre', 'store', 'favorites'])
            ->get()
            ->sortBy(fn ($product) => array_search($product->id, $productIds->all()))
            ->values();

        return ProductResource::collection($products);
    }

    public function toggleProduct(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();

        $existing = ProductFavorite::where('user_id', $user->id)->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
        } else {
            ProductFavorite::create(['user_id' => $user->id, 'product_id' => $product->id]);
        }

        return response()->json([
            'favoritesCount' => $product->favorites()->count(),
            'favoritedByMe' => ! $existing,
        ]);
    }

    public function myStores(Request $request): AnonymousResourceCollection
    {
        $storeIds = StoreFollow::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->pluck('store_id');

        $stores = Store::whereIn('id', $storeIds)
            ->withCount(['products' => fn ($query) => $query->where('status', 'publicado')])
            ->with('follows')
            ->get()
            ->sortBy(fn ($store) => array_search($store->id, $storeIds->all()))
            ->values();

        return StoreResource::collection($stores);
    }

    public function toggleStore(Request $request, Store $store): JsonResponse
    {
        $user = $request->user();

        $existing = StoreFollow::where('user_id', $user->id)->where('store_id', $store->id)->first();

        if ($existing) {
            $existing->delete();
        } else {
            StoreFollow::create(['user_id' => $user->id, 'store_id' => $store->id]);
        }

        return response()->json([
            'followersCount' => $store->follows()->count(),
            'followedByMe' => ! $existing,
        ]);
    }
}
