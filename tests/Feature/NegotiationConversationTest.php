<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\Chat;
use App\Models\Market;
use App\Models\NegotiationConversation;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NegotiationConversationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_buyer_interest_creates_offer_context_conversation_and_notifies_its_seller(): void
    {
        [$offer, $seller] = $this->publishedOffer();
        $offer->market->update(['title' => 'Market listing title must not replace offer details']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $response = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $offer))
            ->assertCreated()
            ->assertJsonPath('created', true)
            ->assertJsonPath('conversation.context.type', Offer::class)
            ->assertJsonPath('conversation.context.id', $offer->id)
            ->assertJsonPath('conversation.context.offer_id', $offer->id)
            ->assertJsonPath('conversation.context.market_id', $offer->market_id)
            ->assertJsonPath('conversation.context.offer_creator_user_id', $offer->user_id)
            ->assertJsonPath('conversation.context.market_seller_user_id', $seller->id)
            ->assertJsonPath('conversation.context.title', 'Robusta Natural AA')
            ->assertJsonPath('conversation.context.reference', $offer->offer_number)
            ->assertJsonPath('conversation.context.quantity', '100.00')
            ->assertJsonPath('conversation.context.price', '4.50')
            ->assertJsonMissingPath('conversation.context.lot_reference')
            ->assertJsonPath('conversation.buyer.id', $buyer->id)
            ->assertJsonPath('conversation.seller.id', $seller->id)
            ->assertJsonPath('conversation.messages.0.type', 'system');

        $conversationId = $response->json('conversation.id');
        $this->assertDatabaseHas('negotiation_conversations', [
            'id' => $conversationId,
            'context_type' => Offer::class,
            'context_id' => $offer->id,
            'buyer_user_id' => $buyer->id,
            'seller_user_id' => $seller->id,
        ]);
        $this->assertDatabaseHas('chats', [
            'negotiation_conversation_id' => $conversationId,
            'role' => 'system',
            'message' => 'Expression of interest initiated for '.$offer->offer_number.'.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->id,
            'type' => 'offer_interest',
            'source_type' => NegotiationConversation::class,
            'source_id' => $conversationId,
        ]);
        $this->assertSame(0, (int) $offer->market->fresh()->reserved_quantity);
    }

    public function test_offer_profile_exposes_interest_action_only_to_an_eligible_buyer(): void
    {
        [$offer, $seller] = $this->publishedOffer();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $this->actingAs($buyer)->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exchange/OfferProfile')
                ->where('auth.user.can_buy_coffee', true)
                ->where('offer.isSeller', false));

        $this->actingAs($seller)->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exchange/OfferProfile')
                ->where('auth.user.can_buy_coffee', false)
                ->where('offer.isSeller', true));
    }

    public function test_repeated_interest_reuses_one_conversation_but_different_buyers_are_separate(): void
    {
        [$offer] = $this->publishedOffer();
        $buyerOne = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $buyerTwo = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $first = $this->actingAs($buyerOne)->postJson(route('offers.express-interest', $offer))->assertCreated();
        $again = $this->actingAs($buyerOne)->postJson(route('offers.express-interest', $offer))->assertOk();
        $otherBuyer = $this->actingAs($buyerTwo)->postJson(route('offers.express-interest', $offer))->assertCreated();

        $this->assertSame($first->json('conversation.id'), $again->json('conversation.id'));
        $this->assertNotSame($first->json('conversation.id'), $otherBuyer->json('conversation.id'));
        $this->assertSame(2, NegotiationConversation::query()->where('context_type', Offer::class)->where('context_id', $offer->id)->count());
        $this->assertSame(1, \App\Models\Notification::query()->where('type', 'offer_interest')->count());
    }

    public function test_messages_and_offer_context_are_isolated_between_conversations(): void
    {
        [$firstOffer] = $this->publishedOffer();
        [$secondOffer] = $this->publishedOffer();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $firstConversationId = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $firstOffer))
            ->assertCreated()
            ->json('conversation.id');
        $secondConversationId = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $secondOffer))
            ->assertCreated()
            ->json('conversation.id');

        $this->assertNotSame($firstConversationId, $secondConversationId);

        $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $firstConversationId), ['message' => 'Message for the first offer only.'])
            ->assertOk();
        $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $secondConversationId), ['message' => 'Message for the second offer only.'])
            ->assertOk();

        $this->actingAs($buyer)
            ->getJson(route('negotiation-conversations.show', $firstConversationId))
            ->assertOk()
            ->assertJsonPath('context.id', $firstOffer->id)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.message', 'Message for the first offer only.')
            ->assertDontSee('Message for the second offer only.');

        $this->actingAs($buyer)
            ->getJson(route('negotiation-conversations.show', $secondConversationId))
            ->assertOk()
            ->assertJsonPath('context.id', $secondOffer->id)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.message', 'Message for the second offer only.')
            ->assertDontSee('Message for the first offer only.');
    }

    public function test_conversation_inbox_shows_the_latest_thread_and_message_once_per_participant(): void
    {
        [$olderOffer, $seller] = $this->publishedOffer();
        [$newerOffer] = $this->publishedOffer($seller);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $olderConversationId = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $olderOffer))
            ->assertCreated()
            ->json('conversation.id');
        $newerConversationId = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $newerOffer))
            ->assertCreated()
            ->json('conversation.id');

        $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $olderConversationId), ['message' => 'Older offer conversation'])
            ->assertOk();
        $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $newerConversationId), ['message' => 'Latest offer conversation'])
            ->assertOk();

        NegotiationConversation::query()->whereKey($olderConversationId)->update(['last_message_at' => now()->subHour()]);
        NegotiationConversation::query()->whereKey($newerConversationId)->update(['last_message_at' => now()]);

        $this->actingAs($buyer)
            ->getJson(route('negotiation-conversations.index'))
            ->assertOk()
            ->assertJsonCount(1, 'conversations')
            ->assertJsonPath('conversations.0.id', $newerConversationId)
            ->assertJsonPath('conversations.0.other_party.id', $seller->id)
            ->assertJsonPath('conversations.0.context.id', $newerOffer->id)
            ->assertJsonPath('conversations.0.last_message.message', 'Latest offer conversation')
            ->assertDontSee('Older offer conversation');

        $outsider = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $this->actingAs($outsider)
            ->getJson(route('negotiation-conversations.index'))
            ->assertOk()
            ->assertJsonCount(0, 'conversations');
    }

    public function test_only_participants_can_read_or_send_messages(): void
    {
        [$offer, $seller] = $this->publishedOffer();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $outsider = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $created = $this->actingAs($buyer)->postJson(route('offers.express-interest', $offer))->assertCreated();
        $id = $created->json('conversation.id');

        $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $id), ['message' => 'Could you share the current quality report?'])
            ->assertOk()
            ->assertJsonPath('messages.1.message', 'Could you share the current quality report?');
        $this->actingAs($seller)
            ->postJson(route('negotiation-conversations.messages.store', $id), ['message' => 'I will share the report shortly.'])
            ->assertOk();
        $this->actingAs($outsider)->getJson(route('negotiation-conversations.show', $id))->assertForbidden();
        $this->actingAs($outsider)
            ->postJson(route('negotiation-conversations.messages.store', $id), ['message' => 'Private message'])
            ->assertForbidden();

        $this->assertSame(3, Chat::query()->where('negotiation_conversation_id', $id)->count());
        $this->assertDatabaseHas('notifications', ['user_id' => $seller->id, 'type' => 'negotiation_message']);
        $this->assertDatabaseHas('notifications', ['user_id' => $buyer->id, 'type' => 'negotiation_message']);
        $this->assertSame(0, (int) $offer->market->fresh()->reserved_quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_buyer_can_delete_only_their_own_user_message(): void
    {
        [$offer, $seller] = $this->publishedOffer();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $outsider = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $conversationId = $this->actingAs($buyer)
            ->postJson(route('offers.express-interest', $offer))
            ->assertCreated()
            ->json('conversation.id');
        $conversation = NegotiationConversation::query()->findOrFail($conversationId);

        $buyerMessage = $this->actingAs($buyer)
            ->postJson(route('negotiation-conversations.messages.store', $conversationId), ['message' => 'Please send the latest grading report.'])
            ->assertOk()
            ->json('messages.1.id');
        $sellerMessage = $this->actingAs($seller)
            ->postJson(route('negotiation-conversations.messages.store', $conversationId), ['message' => 'I will send it shortly.'])
            ->assertOk()
            ->json('messages.2.id');
        $systemMessage = (int) Chat::query()->where('negotiation_conversation_id', $conversationId)->where('role', 'system')->value('id');

        $this->actingAs($buyer)
            ->deleteJson(route('negotiation-conversations.messages.destroy', [$conversationId, $buyerMessage]))
            ->assertOk()
            ->assertJsonPath('messages.1.status', 'deleted')
            ->assertJsonPath('messages.1.can_delete', false);

        $this->assertDatabaseHas('chats', [
            'id' => $buyerMessage,
            'negotiation_conversation_id' => $conversationId,
            'status' => 'deleted',
            'message' => '',
        ]);

        $this->actingAs($buyer)
            ->deleteJson(route('negotiation-conversations.messages.destroy', [$conversationId, $sellerMessage]))
            ->assertForbidden();
        $this->actingAs($buyer)
            ->deleteJson(route('negotiation-conversations.messages.destroy', [$conversationId, $systemMessage]))
            ->assertForbidden();
        $this->actingAs($outsider)
            ->deleteJson(route('negotiation-conversations.messages.destroy', [$conversationId, $buyerMessage]))
            ->assertForbidden();
        $this->assertSame((int) $buyer->id, (int) $conversation->fresh()->buyer_user_id);
    }

    public function test_seller_cannot_express_interest_in_own_offer_and_non_buyers_are_denied(): void
    {
        [$offer, $seller] = $this->publishedOffer();
        $seller->forceFill(['trade_role' => 'buyer_seller'])->save();
        $buyer = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);

        $this->actingAs($seller)->postJson(route('offers.express-interest', $offer))->assertUnprocessable();
        $this->actingAs($buyer)->postJson(route('offers.express-interest', $offer))->assertForbidden();
        $this->assertDatabaseCount('negotiation_conversations', 0);
    }

    public function test_unavailable_or_closed_offers_cannot_start_a_conversation(): void
    {
        [$offer] = $this->publishedOffer();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $offer->market->update(['available_quantity' => 0]);

        $this->actingAs($buyer)->postJson(route('offers.express-interest', $offer))->assertUnprocessable();
        $this->assertDatabaseCount('negotiation_conversations', 0);
    }

    public function test_pending_offer_can_start_interest_on_a_currently_discoverable_listing(): void
    {
        [$offer] = $this->publishedOffer();
        $offer->update(['status' => 'pending']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $this->actingAs($buyer)->postJson(route('offers.express-interest', $offer))
            ->assertCreated()
            ->assertJsonPath('conversation.context.id', $offer->id);

        $this->assertSame(0, (int) $offer->market->fresh()->reserved_quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_open_unclaimed_offer_can_start_interest_without_reserving_or_purchasing(): void
    {
        [$offer] = $this->publishedOffer();
        $offer->update(['status' => 'open']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $this->actingAs($buyer)->postJson(route('offers.express-interest', $offer))->assertCreated();
        $this->assertDatabaseCount('negotiation_conversations', 1);
        $this->assertSame(0, (int) $offer->market->fresh()->reserved_quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_express_interest_rechecks_listing_offer_ownership_and_market_expiry(): void
    {
        [$expiredOffer] = $this->publishedOffer();
        $expiredOffer->market->update(['metadata' => ['offer_expires_at' => now()->subDay()->toDateString()]]);
        [$mismatchedOffer] = $this->publishedOffer();
        $mismatchedOffer->update(['user_id' => User::factory()->create()->id]);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);

        $this->actingAs($buyer)->postJson(route('offers.express-interest', $expiredOffer))->assertUnprocessable();
        $this->actingAs($buyer)->postJson(route('offers.express-interest', $mismatchedOffer))->assertUnprocessable();
        $this->assertDatabaseCount('negotiation_conversations', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, (int) $expiredOffer->market->fresh()->reserved_quantity);
        $this->assertSame(0, (int) $mismatchedOffer->market->fresh()->reserved_quantity);
    }

    /** @return array{Offer, User} */
    private function publishedOffer(?User $seller = null): array
    {
        $seller ??= User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $lot = \App\Models\Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-CHAT-'.strtoupper(Str::random(6)),
            'process' => 'Natural',
            'grade' => 'AA',
            'quantity_bags' => 20,
            'bag_weight_kg' => 60,
            'status' => 'listing_ready',
            'net_weight_kg' => 1200,
            'origin' => 'Uganda',
        ]);
        $market = Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Robusta AA Natural',
            'quantity' => 100,
            'available_quantity' => 100,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.5,
            'minimum_order_quantity' => 10,
            'pricing_type' => 'fixed',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta', 'origin' => 'Uganda', 'process' => 'Natural'],
        ]);
        $offer = Offer::query()->create([
            'offer_number' => 'OFR-'.strtoupper(Str::random(8)),
            'user_id' => $seller->id,
            'market_id' => $market->id,
            'crop_type' => 'Robusta',
            'variety' => 'Natural',
            'grade' => 'AA',
            'quantity' => 100,
            'unit_price' => 4.5,
            'total_amount' => 450,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        return [$offer, $seller];
    }
}
