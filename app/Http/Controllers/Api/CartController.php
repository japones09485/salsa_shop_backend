<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request): CartResource
    {
        $cart = $this->cartFor($request->user());

        return new CartResource($cart->load('items.product.images', 'items.product.store'));
    }

    public function addItem(Request $request): CartResource
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->cartFor($request->user());
        $product = Product::findOrFail($data['product_id']);

        $existing = $cart->items()
            ->where('product_id', $data['product_id'])
            ->where('variant_id', $data['variant_id'] ?? null)
            ->first();

        $requestedQty = ($existing?->qty ?? 0) + $data['qty'];
        abort_if(
            $requestedQty > $product->stock,
            422,
            $product->stock > 0
                ? "Solo quedan {$product->stock} unidades de \"{$product->name}\" disponibles."
                : "\"{$product->name}\" ya no tiene unidades disponibles."
        );

        if ($existing) {
            $existing->increment('qty', $data['qty']);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'variant_id' => $data['variant_id'] ?? null,
                'qty' => $data['qty'],
                'price_snapshot' => $product->price,
            ]);
        }

        return new CartResource($cart->load('items.product.images', 'items.product.store'));
    }

    public function updateItem(Request $request, CartItem $item): CartResource
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $product = $item->product;
        abort_if(
            $data['qty'] > $product->stock,
            422,
            $product->stock > 0
                ? "Solo quedan {$product->stock} unidades de \"{$product->name}\" disponibles."
                : "\"{$product->name}\" ya no tiene unidades disponibles."
        );

        $item->update($data);

        return new CartResource($item->cart->load('items.product.images', 'items.product.store'));
    }

    public function removeItem(Request $request, CartItem $item): CartResource
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);

        $cart = $item->cart;
        $item->delete();

        return new CartResource($cart->load('items.product.images', 'items.product.store'));
    }

    private function cartFor(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }
}
