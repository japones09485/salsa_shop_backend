<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with(['items.product', 'payment'])
            ->latest()
            ->get();

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return new OrderResource($order->load(['items.product', 'payment']));
    }

    public function store(OrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = Cart::with('items.product')->where('user_id', $user->id)->first();

        abort_if(! $cart || $cart->items->isEmpty(), 422, 'Tu carrito está vacío.');

        $address = $this->resolveAddress($request, $user);
        $itemsByStore = $cart->items->groupBy(fn ($item) => $item->product->store_id);
        $orders = [];

        DB::transaction(function () use ($cart, $itemsByStore, $user, $address, &$orders): void {
            // Lock every product row involved before trusting its stock — without
            // this, two simultaneous checkouts for the last unit of the same
            // product can both read "1 in stock" and both succeed.
            $lockedProducts = Product::whereIn('id', $cart->items->pluck('product_id')->unique())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cart->items as $item) {
                $product = $lockedProducts->get($item->product_id);
                abort_if(
                    ! $product || $item->qty > $product->stock,
                    409,
                    $product && $product->stock > 0
                        ? "Solo quedan {$product->stock} unidades de \"{$product->name}\" disponibles."
                        : '"' . ($product->name ?? 'Este producto') . '" ya no tiene unidades disponibles.'
                );
            }

            foreach ($itemsByStore as $storeId => $items) {
                $subtotal = $items->sum(fn ($item) => $item->price_snapshot * $item->qty);

                $order = Order::create([
                    'user_id' => $user->id,
                    'store_id' => $storeId,
                    'address_id' => $address->id,
                    'status' => 'creado',
                    'subtotal' => $subtotal,
                    'shipping_cost' => 0,
                    'total' => $subtotal,
                ]);

                foreach ($items as $item) {
                    $order->items()->create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'qty' => $item->qty,
                        'unit_price' => $item->price_snapshot,
                    ]);
                }

                // Stock is NOT decremented here — only once Wompi confirms the
                // payment as APPROVED (see PaymentController::applyToOrder()).
                // An order sitting in "creado" (payment never attempted, checkout
                // page never loaded, etc.) must never have touched stock at all.

                $orders[] = $order->load(['items.product', 'payment']);
            }
        });

        $cart->items()->delete();

        return response()->json([
            'orders' => OrderResource::collection(collect($orders)),
        ], 201);
    }

    private function resolveAddress(OrderRequest $request, User $user): Address
    {
        if ($request->filled('address_id')) {
            return Address::where('user_id', $user->id)->findOrFail($request->input('address_id'));
        }

        return Address::create([
            'user_id' => $user->id,
            'full_name' => $request->input('full_name'),
            'phone' => $request->input('phone'),
            'line1' => $request->input('line1'),
            'line2' => $request->input('line2'),
            'city' => $request->input('city'),
            'department' => $request->input('department'),
            'is_default' => false,
        ]);
    }
}
