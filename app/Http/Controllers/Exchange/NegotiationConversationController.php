<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\NegotiationConversation;
use App\Models\Offer;
use App\Services\NegotiationConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NegotiationConversationController extends Controller
{
    public function __construct(private readonly NegotiationConversationService $conversations)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'conversations' => $this->conversations->inboxForParticipant($request->user()),
        ]);
    }

    public function expressInterest(Request $request, Offer $offer): JsonResponse
    {
        $result = $this->conversations->expressInterest($offer, $request->user());
        $conversation = $this->conversations->conversationForParticipant($result['conversation'], $request->user(), true);

        return response()->json([
            'conversation' => $this->conversations->shape($conversation, $request->user()),
            'created' => $result['created'],
        ], $result['created'] ? 201 : 200);
    }

    public function show(Request $request, NegotiationConversation $conversation): JsonResponse
    {
        $conversation = $this->conversations->conversationForParticipant($conversation, $request->user(), $request->boolean('mark_read'));

        return response()->json($this->conversations->shape($conversation, $request->user()));
    }

    public function message(Request $request, NegotiationConversation $conversation): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:3000']]);
        $this->conversations->sendMessage($conversation, $request->user(), $data['message']);
        $conversation = $this->conversations->conversationForParticipant($conversation, $request->user(), true);

        return response()->json($this->conversations->shape($conversation, $request->user()));
    }

    public function deleteMessage(Request $request, NegotiationConversation $conversation, Chat $chat): JsonResponse
    {
        $this->conversations->deleteBuyerMessage($conversation, $chat, $request->user());
        $conversation = $this->conversations->conversationForParticipant($conversation, $request->user(), true);

        return response()->json($this->conversations->shape($conversation, $request->user()));
    }
}
