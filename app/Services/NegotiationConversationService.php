<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\Market;
use App\Models\NegotiationConversation;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class NegotiationConversationService
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /**
     * Retrieve or create one private conversation for this buyer and offer.
     * The offer row is locked so repeated submissions serialize before the
     * unique typed-context/buyer constraint is reached.
     *
     * @return array{conversation: NegotiationConversation, created: bool}
     */
    public function expressInterest(Offer $offer, User $buyer): array
    {
        abort_unless($buyer->canBuyCoffee(), 403);

        return DB::transaction(function () use ($offer, $buyer): array {
            $lockedOffer = Offer::query()->lockForUpdate()->findOrFail($offer->id);
            $market = Market::query()
                ->publiclyDiscoverable()
                ->whereKey($lockedOffer->market_id)
                ->lockForUpdate()
                ->first();

            if (! $market || ! in_array($lockedOffer->status, ['open', 'pending'], true)) {
                throw ValidationException::withMessages([
                    'offer' => 'This offer is not active on a live market listing.',
                ]);
            }

            if ((int) $lockedOffer->market_id !== (int) $market->id
                || ($lockedOffer->user_id !== null && (int) $lockedOffer->user_id !== (int) $market->user_id)) {
                throw ValidationException::withMessages([
                    'offer' => 'This offer is not associated with the listing seller.',
                ]);
            }

            $available = app(MarketService::class)->availableListingQuantity($market);

            if ((float) $available <= 0 || (float) $lockedOffer->quantity > (float) $available) {
                throw ValidationException::withMessages([
                    'offer' => 'This offer has no available quantity for a new enquiry.',
                ]);
            }

            $seller = $market->user;
            if (! $seller || (int) $seller->id === (int) $buyer->id) {
                throw ValidationException::withMessages([
                    'offer' => 'You cannot express interest in your own offer.',
                ]);
            }

            $conversation = NegotiationConversation::query()
                ->where('context_type', $lockedOffer->getMorphClass())
                ->where('context_id', $lockedOffer->id)
                ->where('buyer_user_id', $buyer->id)
                ->lockForUpdate()
                ->first();
            $created = false;

            if (! $conversation) {
                $conversation = NegotiationConversation::query()->create([
                    'context_type' => $lockedOffer->getMorphClass(),
                    'context_id' => $lockedOffer->id,
                    'buyer_user_id' => $buyer->id,
                    'seller_user_id' => $seller->id,
                    'buyer_business_profile_id' => $buyer->businessProfile()->value('id'),
                    'seller_business_profile_id' => $seller->businessProfile()->value('id'),
                    'status' => 'open',
                    'last_message_at' => now(),
                ]);
                $created = true;

                Chat::query()->create([
                    'user_id' => $buyer->id,
                    'negotiation_conversation_id' => $conversation->id,
                    'role' => 'system',
                    'status' => 'sent',
                    'message' => 'Expression of interest initiated for '.$lockedOffer->offer_number.'.',
                ]);
                $buyerLabel = $buyer->businessProfile()->value('business_name') ?: $buyer->name;

                DB::afterCommit(function () use ($conversation, $lockedOffer, $buyerLabel, $seller): void {
                    try {
                        $this->notifications->notifyOnce(
                            userId: (int) $seller->id,
                            type: 'offer_interest',
                            category: 'trading',
                            title: 'A buyer expressed interest in your offer',
                            body: $buyerLabel.' is interested in '.$lockedOffer->offer_number.'.',
                            priority: 'normal',
                            actionUrl: route('offers.show', $lockedOffer).'?conversation='.$conversation->id,
                            icon: 'chat-dots',
                            data: [
                                'conversation_id' => $conversation->id,
                                'offer_id' => $lockedOffer->id,
                                'offer_reference' => $lockedOffer->offer_number,
                                'buyer_id' => $buyer->id,
                            ],
                            source: $conversation,
                        );
                    } catch (\Throwable $exception) {
                        Log::warning('Could not create the seller notification for an offer expression of interest.', [
                            'conversation_id' => $conversation->id,
                            'offer_id' => $lockedOffer->id,
                            'seller_user_id' => $seller->id,
                            'exception' => $exception::class,
                        ]);
                    }
                });
            }

            return ['conversation' => $conversation->load(['context.market', 'buyer', 'seller', 'messages.user']), 'created' => $created];
        });
    }

    public function conversationForParticipant(NegotiationConversation $conversation, User $user, bool $markRead = false): NegotiationConversation
    {
        abort_unless($conversation->includesParticipant($user), 403);

        if ($markRead) {
            $readColumn = (int) $conversation->buyer_user_id === (int) $user->id
                ? 'buyer_last_read_at'
                : 'seller_last_read_at';
            $conversation->forceFill([$readColumn => now()])->save();
        }

        return $conversation->load([
            'context' => function (MorphTo $morphTo): void {
                $morphTo->morphWith([Offer::class => ['market']]);
            },
            'buyer:id,first_name,last_name',
            'seller:id,first_name,last_name',
            'buyerBusinessProfile:id,business_name',
            'sellerBusinessProfile:id,business_name',
            'messages.user:id,first_name,last_name',
        ]);
    }

    /**
     * Return one most-recent conversation per counterpart for the inbox.
     * Messages are reduced to the latest message so opening the chat never
     * requires loading every conversation history up front.
     *
     * @return array<int, array<string, mixed>>
     */
    public function inboxForParticipant(User $user): array
    {
        $conversations = NegotiationConversation::query()
            ->where(fn (Builder $query) => $query
                ->where('buyer_user_id', $user->id)
                ->orWhere('seller_user_id', $user->id))
            ->with([
                'context' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([Offer::class => ['market']]);
                },
                'buyer:id,first_name,last_name',
                'seller:id,first_name,last_name',
                'buyerBusinessProfile:id,business_name',
                'sellerBusinessProfile:id,business_name',
                'latestMessage.user:id,first_name,last_name',
            ])
            ->withCount(['messages as unread_count' => function (Builder $query) use ($user): void {
                $query->where('chats.user_id', '!=', $user->id)
                    ->where('chats.status', '!=', 'deleted')
                    ->whereRaw(
                        '(negotiation_conversations.buyer_user_id = ? AND (negotiation_conversations.buyer_last_read_at IS NULL OR chats.created_at > negotiation_conversations.buyer_last_read_at)) OR (negotiation_conversations.seller_user_id = ? AND (negotiation_conversations.seller_last_read_at IS NULL OR chats.created_at > negotiation_conversations.seller_last_read_at))',
                        [$user->id, $user->id],
                    );
            }])
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        // A participant may have more than one offer conversation with the
        // same person. Show their latest one in the inbox, while preserving
        // each conversation and its offer-specific history on the server.
        $latestPerParticipant = $conversations->unique(function (NegotiationConversation $conversation) use ($user): int {
            return (int) $conversation->buyer_user_id === (int) $user->id
                ? (int) $conversation->seller_user_id
                : (int) $conversation->buyer_user_id;
        });

        return $latestPerParticipant
            ->map(fn (NegotiationConversation $conversation): array => $this->shapePreview($conversation, $user))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function shapePreview(NegotiationConversation $conversation, User $viewer): array
    {
        abort_unless($conversation->includesParticipant($viewer), 403);

        $isBuyer = (int) $conversation->buyer_user_id === (int) $viewer->id;
        $otherUser = $isBuyer ? $conversation->seller : $conversation->buyer;
        $otherBusiness = $isBuyer ? $conversation->sellerBusinessProfile : $conversation->buyerBusinessProfile;
        $contextRecord = $conversation->context;
        $offer = $contextRecord instanceof Offer && (int) $contextRecord->id === (int) $conversation->context_id
            ? $contextRecord
            : null;
        $lastMessage = $conversation->latestMessage;
        $market = $offer?->market;
        $offerTitle = $offer
            ? trim(implode(' ', array_filter([$offer->crop_type, $offer->variety, $offer->grade])))
            : null;

        return [
            'id' => $conversation->id,
            'status' => $conversation->status,
            'other_party' => [
                'id' => $otherUser?->id,
                'name' => $otherBusiness?->business_name ?: $otherUser?->name,
                'business_name' => $otherBusiness?->business_name,
            ],
            'context' => [
                'type' => $conversation->context_type,
                'id' => $offer?->id ?? $conversation->context_id,
                'label' => $offer?->offer_number ?? $contextRecord?->getAttribute('reference') ?? 'Trading conversation',
                'title' => $offer ? ($offerTitle ?: $offer->crop_type) : ($contextRecord?->getAttribute('title') ?? class_basename($contextRecord)),
                'url' => $offer ? route('offers.show', $offer) : null,
            ],
            'last_message' => $lastMessage ? [
                'sender_id' => (int) $lastMessage->user_id,
                'sender_name' => $lastMessage->role === 'system' ? 'Bean Origin' : ($lastMessage->user?->name ?? 'Participant'),
                'type' => $lastMessage->role === 'system' ? 'system' : 'text',
                'message' => $lastMessage->status === 'deleted' ? 'Message deleted' : $lastMessage->message,
                'created_at' => $lastMessage->created_at?->toIso8601String(),
            ] : null,
            'last_message_at' => ($conversation->last_message_at ?? $lastMessage?->created_at ?? $conversation->created_at)?->toIso8601String(),
            'unread_count' => (int) ($conversation->unread_count ?? 0),
        ];
    }

    public function sendMessage(NegotiationConversation $conversation, User $sender, string $message): Chat
    {
        abort_unless($conversation->includesParticipant($sender), 403);
        if ($conversation->status !== 'open') {
            throw ValidationException::withMessages(['message' => 'This conversation is closed to new messages.']);
        }

        return DB::transaction(function () use ($conversation, $sender, $message): Chat {
            $locked = NegotiationConversation::query()->lockForUpdate()->findOrFail($conversation->id);
            abort_unless($locked->includesParticipant($sender), 403);
            if ($locked->status !== 'open') {
                throw ValidationException::withMessages(['message' => 'This conversation is closed to new messages.']);
            }

            $chat = Chat::query()->create([
                'user_id' => $sender->id,
                'negotiation_conversation_id' => $locked->id,
                'role' => 'user',
                'status' => 'sent',
                'message' => trim($message),
            ]);
            $locked->update(['last_message_at' => $chat->created_at]);

            $recipientId = (int) $locked->buyer_user_id === (int) $sender->id
                ? (int) $locked->seller_user_id
                : (int) $locked->buyer_user_id;
            $offer = $locked->context;
            $offerUrl = $offer instanceof Offer ? route('offers.show', $offer) : route('dashboard');

            DB::afterCommit(function () use ($recipientId, $sender, $locked, $offer, $offerUrl, $chat): void {
                try {
                    $this->notifications->notify(
                        userId: $recipientId,
                        type: 'negotiation_message',
                        category: 'trading',
                        title: 'New message about a coffee offer',
                        body: $sender->name.' sent a message about '.($offer instanceof Offer ? $offer->offer_number : 'a trading conversation').'.',
                        priority: 'normal',
                        actionUrl: $offerUrl.'?conversation='.$locked->id,
                        icon: 'chat-dots',
                        data: ['conversation_id' => $locked->id, 'message_id' => $chat->id, 'context_type' => $locked->context_type, 'context_id' => $locked->context_id],
                        source: $chat,
                    );
                } catch (\Throwable $exception) {
                    Log::warning('Could not create a private conversation message notification.', [
                        'conversation_id' => $locked->id,
                        'message_id' => $chat->id,
                        'recipient_user_id' => $recipientId,
                        'exception' => $exception::class,
                    ]);
                }
            });

            return $chat->load('user:id,first_name,last_name');
        });
    }

    public function deleteBuyerMessage(NegotiationConversation $conversation, Chat $chat, User $buyer): void
    {
        abort_unless((int) $conversation->buyer_user_id === (int) $buyer->id, 403);

        DB::transaction(function () use ($conversation, $chat, $buyer): void {
            $lockedConversation = NegotiationConversation::query()->lockForUpdate()->findOrFail($conversation->id);
            abort_unless((int) $lockedConversation->buyer_user_id === (int) $buyer->id, 403);

            $lockedChat = Chat::query()
                ->where('negotiation_conversation_id', $lockedConversation->id)
                ->lockForUpdate()
                ->findOrFail($chat->id);

            abort_unless((int) $lockedChat->user_id === (int) $buyer->id && $lockedChat->role === 'user', 403);

            if ($lockedChat->status === 'deleted') {
                return;
            }

            $lockedChat->update([
                'message' => '',
                'status' => 'deleted',
            ]);
        });
    }

    /** @return array<string, mixed> */
    public function shape(NegotiationConversation $conversation, User $viewer): array
    {
        abort_unless($conversation->includesParticipant($viewer), 403);

        $contextRecord = $conversation->context;
        $offer = $contextRecord instanceof Offer
            && (int) $contextRecord->id === (int) $conversation->context_id
            ? $contextRecord
            : null;
        $market = $offer?->market;
        $offerTitle = $offer
            ? trim(implode(' ', array_filter([$offer->crop_type, $offer->variety, $offer->grade])))
            : null;
        $messages = $conversation->messages->map(fn (Chat $chat): array => [
            'id' => $chat->id,
            'sender_id' => (int) $chat->user_id,
            'sender_name' => $chat->role === 'system' ? 'Bean Origin' : ($chat->user?->name ?? 'Participant'),
            'type' => $chat->role === 'system' ? 'system' : 'text',
            'message' => $chat->status === 'deleted' ? 'This message was deleted.' : $chat->message,
            'status' => $chat->status,
            'can_delete' => (int) $conversation->buyer_user_id === (int) $viewer->id
                && (int) $chat->user_id === (int) $viewer->id
                && $chat->role === 'user'
                && $chat->status !== 'deleted',
            'created_at' => $chat->created_at?->toIso8601String(),
            'offer_url' => $offer ? route('offers.show', $offer) : null,
            'offer_reference' => $offer?->offer_number,
        ])->values();

        $readAt = (int) $conversation->buyer_user_id === (int) $viewer->id
            ? $conversation->buyer_last_read_at
            : $conversation->seller_last_read_at;
        $unreadCount = $conversation->messages->filter(fn (Chat $chat): bool =>
            $chat->status !== 'deleted'
            &&
            (int) $chat->user_id !== (int) $viewer->id
            && ($readAt === null || $chat->created_at?->gt($readAt))
        )->count();

        return [
            'id' => $conversation->id,
            'status' => $conversation->status,
            'context' => [
                'type' => $conversation->context_type,
                'id' => $offer?->id ?? $conversation->context_id,
                'label' => $offer?->offer_number ?? $contextRecord?->getAttribute('reference') ?? 'Trading conversation',
                'url' => $offer ? route('offers.show', $offer) : null,
                'offer_id' => $offer?->id,
                'reference' => $offer?->offer_number,
                'title' => $offer ? ($offerTitle ?: $offer->crop_type) : ($contextRecord?->getAttribute('title') ?? class_basename($contextRecord)),
                'status' => $offer?->status,
                'crop_type' => $offer?->crop_type,
                'variety' => $offer?->variety,
                'grade' => $offer?->grade,
                'market_id' => $offer?->market_id,
                'available_quantity' => $market?->available_quantity !== null
                    ? (float) $market->available_quantity
                    : ($market?->quantity !== null ? max((float) $market->quantity - (float) ($market->reserved_quantity ?? 0), 0) : null),
                'minimum_order_quantity' => $market?->minimum_order_quantity !== null ? (float) $market->minimum_order_quantity : null,
                'offer_creator_user_id' => $offer?->user_id,
                'market_seller_user_id' => $market?->user_id,
                'market_title' => $market?->title,
                'origin' => $offer instanceof Offer ? $market?->origin : null,
                'quantity' => $offer instanceof Offer ? $offer->quantity : null,
                'unit' => $offer instanceof Offer ? ($market?->unit ?? 'kg') : null,
                'currency' => $offer instanceof Offer ? $offer->currency : null,
                'price' => $offer instanceof Offer ? $offer->unit_price : null,
                'total_amount' => $offer?->total_amount,
                'incoterm' => $offer?->incoterm,
                'delivery_location' => $market?->delivery_location,
            ],
            'buyer' => [
                'id' => $conversation->buyer_user_id,
                'name' => $conversation->buyer?->name,
                'business_id' => $conversation->buyer_business_profile_id,
                'business_name' => $conversation->buyerBusinessProfile?->business_name,
            ],
            'seller' => [
                'id' => $conversation->seller_user_id,
                'name' => $conversation->seller?->name,
                'business_id' => $conversation->seller_business_profile_id,
                'business_name' => $conversation->sellerBusinessProfile?->business_name,
            ],
            'messages' => $messages,
            'unread_count' => $unreadCount,
        ];
    }
}
