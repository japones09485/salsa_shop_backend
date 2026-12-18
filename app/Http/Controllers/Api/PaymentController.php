<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Start a Wompi Web Checkout session for an order and hand the frontend
     * a ready-to-use redirect URL. Wompi never talks to us synchronously —
     * the real confirmation always comes later through the webhook.
     *
     * Every order belongs to exactly one store (the cart is split by store_id
     * when the order is created), so the checkout is always signed and paid
     * with that store's own Wompi keys — the money settles directly into the
     * seller's Wompi account, never a platform-wide one.
     */
    public function createIntent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::with('store')
            ->where('id', $data['order_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        abort_unless($order->status === 'creado', 422, 'Este pedido ya no está pendiente de pago.');

        $store = $order->store;
        $walletReady = $store && $store->wompi_public_key && $store->wompi_integrity_secret && $store->wompi_events_secret;

        abort_unless($walletReady, 422, 'Esta tienda todavía no configuró sus datos de pago. Contacta al vendedor.');

        $reference = 'order-' . $order->id . '-' . Str::random(8);
        $amountInCents = (int) round($order->total * 100);
        $currency = 'COP';

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            ['gateway' => 'wompi', 'reference' => $reference, 'status' => 'pendiente'],
        );

        $signature = hash(
            'sha256',
            $reference . $amountInCents . $currency . $store->wompi_integrity_secret,
        );

        // Built by hand instead of http_build_query(): that helper percent-encodes
        // the ":" in the "signature:integrity" key (Wompi's own param name, not
        // ours) into "%3A", which trips CloudFront's WAF on Wompi's checkout
        // domain — it comes back as a generic 403 before Wompi's app ever sees
        // the request. Keys stay literal; only values are encoded.
        $params = [
            'public-key' => $store->wompi_public_key,
            'currency' => $currency,
            'amount-in-cents' => $amountInCents,
            'reference' => $reference,
            'signature:integrity' => $signature,
            'redirect-url' => config('app.frontend_url') . "/pedidos/{$order->id}",
        ];

        $queryString = collect($params)
            ->map(fn ($value, $key) => $key . '=' . rawurlencode((string) $value))
            ->implode('&');

        $checkoutUrl = config('services.wompi.checkout_url') . '?' . $queryString;

        return response()->json(['checkoutUrl' => $checkoutUrl]);
    }

    /**
     * Wompi's async confirmation. Each seller's own Wompi account fires this
     * for their own transactions, so the event is signed with that store's
     * events secret — we resolve which one via the payment reference before
     * verifying, then never touch anything until the checksum matches.
     */
    public function wompiWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        $transaction = data_get($payload, 'data.transaction', []);
        $reference = $transaction['reference'] ?? null;
        $wompiStatus = $transaction['status'] ?? null;

        $payment = Payment::with('order.store')->where('reference', $reference)->first();

        if (! $payment || ! $payment->order || ! $payment->order->store) {
            // Unknown reference (e.g. leftover sandbox event) — ack so Wompi stops retrying.
            return response()->json(['message' => 'unknown reference']);
        }

        $secret = $payment->order->store->wompi_events_secret;

        if (! $secret || ! $this->hasValidSignature($payload, $secret)) {
            return response()->json(['message' => 'invalid signature'], 400);
        }

        $newStatus = $this->mapStatus($wompiStatus);
        $alreadyProcessed = $payment->status === $newStatus;

        $payment->update(['status' => $newStatus, 'raw_payload' => $payload]);

        if (! $alreadyProcessed) {
            $this->applyToOrder($payment->order, $wompiStatus);
        }

        return response()->json(['message' => 'ok']);
    }

    private function hasValidSignature(array $payload, string $secret): bool
    {
        $properties = data_get($payload, 'signature.properties', []);
        $checksum = data_get($payload, 'signature.checksum');
        $timestamp = data_get($payload, 'timestamp');

        if (empty($properties) || ! $checksum) {
            return false;
        }

        $concatenated = '';
        foreach ($properties as $property) {
            $concatenated .= data_get($payload, "data.{$property}");
        }
        $concatenated .= $timestamp . $secret;

        return hash_equals(hash('sha256', $concatenated), (string) $checksum);
    }

    private function applyToOrder(Order $order, ?string $wompiStatus): void
    {
        if ($wompiStatus === 'APPROVED') {
            // Stock only ever moves here, once money is actually confirmed —
            // never at order creation, and never speculatively. Locked the same
            // way as order creation, in case two approved payments for the same
            // product land at once.
            DB::transaction(function () use ($order): void {
                $lockedProducts = Product::whereIn('id', $order->items->pluck('product_id')->unique())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($order->items as $item) {
                    $lockedProducts->get($item->product_id)?->decrement('stock', $item->qty);
                }

                $order->update(['status' => 'pagado']);
            });

            return;
        }

        if (in_array($wompiStatus, ['DECLINED', 'VOIDED', 'ERROR'], true) && $order->status === 'creado') {
            $order->update(['status' => 'cancelado']);
        }
    }

    private function mapStatus(?string $wompiStatus): string
    {
        return match ($wompiStatus) {
            'APPROVED' => 'aprobado',
            'DECLINED' => 'rechazado',
            'VOIDED' => 'anulado',
            default => 'pendiente',
        };
    }
}
