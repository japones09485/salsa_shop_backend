<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductReviewResource;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    private const PURCHASED_STATUSES = ['pagado', 'preparacion', 'enviado', 'entregado'];

    public function index(Product $product): JsonResponse
    {
        $reviews = $product->reviews()->with('user')->latest()->get();

        return response()->json([
            'data' => ProductReviewResource::collection($reviews),
            'meta' => [
                'count' => $reviews->count(),
                'avg' => $reviews->count() ? round((float) $reviews->avg('rating'), 2) : null,
            ],
        ]);
    }

    public function mine(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();

        $myReview = ProductReview::where('product_id', $product->id)->where('user_id', $user->id)->first();

        return response()->json([
            'canReview' => (bool) $this->purchasedOrderItem($user->id, $product->id),
            'myReview' => $myReview ? new ProductReviewResource($myReview) : null,
        ]);
    }

    public function store(Request $request, Product $product): ProductReviewResource
    {
        $user = $request->user();

        $orderItem = $this->purchasedOrderItem($user->id, $product->id);
        abort_unless($orderItem, 403, 'Solo puedes comentar productos que hayas comprado.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $review = ProductReview::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $user->id],
            [
                'order_item_id' => $orderItem->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'],
            ],
        );

        return new ProductReviewResource($review->load('user'));
    }

    private function purchasedOrderItem(int $userId, int $productId): ?OrderItem
    {
        return OrderItem::where('product_id', $productId)
            ->whereHas('order', fn ($query) => $query->where('user_id', $userId)
                ->whereIn('status', self::PURCHASED_STATUSES))
            ->latest('id')
            ->first();
    }
}
