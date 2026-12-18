<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Conversation::with(['buyer', 'store', 'product', 'lastMessage'])
            ->withCount(['messages as unread_count' => function ($inner) use ($user) {
                $inner->whereNull('read_at')->where('sender_user_id', '!=', $user->id);
            }]);

        if ($user->store_id) {
            $query->where('store_id', $user->store_id);
        } else {
            $query->where('buyer_id', $user->id);
        }

        $conversations = $query->orderByDesc('last_message_at')->get();

        return ConversationResource::collection($conversations);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        abort_if($user->store_id === (int) $data['store_id'], 422, 'No puedes escribirte a tu propia tienda.');

        $conversation = Conversation::firstOrCreate(
            ['buyer_id' => $user->id, 'store_id' => $data['store_id']],
            ['product_id' => $data['product_id'] ?? null],
        );

        if (! is_null($data['product_id'] ?? null) && $conversation->product_id === null) {
            $conversation->update(['product_id' => $data['product_id']]);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $user->id,
            'body' => $data['body'],
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);

        return (new ConversationResource($conversation->load(['buyer', 'store', 'product', 'lastMessage'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParty($request, $conversation);

        $conversation->load(['buyer', 'store', 'product']);
        $messages = $conversation->messages()->with('sender')->get();

        Message::where('conversation_id', $conversation->id)
            ->whereNull('read_at')
            ->where('sender_user_id', '!=', $request->user()->id)
            ->update(['read_at' => now()]);

        return response()->json([
            'conversation' => new ConversationResource($conversation),
            'messages' => MessageResource::collection($messages),
        ]);
    }

    public function sendMessage(Request $request, Conversation $conversation): MessageResource
    {
        $this->authorizeParty($request, $conversation);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);

        return new MessageResource($message->load('sender'));
    }

    private function authorizeParty(Request $request, Conversation $conversation): void
    {
        $user = $request->user();
        $isBuyer = $user->id === $conversation->buyer_id;
        $isSellerStaff = $user->store_id !== null && $user->store_id === $conversation->store_id;

        abort_unless($isBuyer || $isSellerStaff, 403);
    }
}
