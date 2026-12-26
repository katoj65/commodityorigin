<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\Chat;
use App\Models\FobMetadata;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestQuote;
use App\Models\Market;
use App\Models\Offer;
use App\Models\OfferProposal;
use App\Models\NegotiationConversation;
use App\Models\User;
use App\Services\LotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OffersModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_offers_index_displays_only_pending_offer_records_joined_to_market_and_users(): void
    {
        $seller = User::factory()->create(['first_name' => 'Listing', 'last_name' => 'Seller']);
        $buyer = User::factory()->create(['first_name' => 'Requesting', 'last_name' => 'Buyer']);
        $market = $this->offer($seller, $this->lot($seller), [
            'title' => 'Washed Arabica AA',
            'unit' => 'kg',
            'metadata' => ['origin' => 'Uganda'],
        ]);
        $pending = $this->offerRecord($buyer, $market, ['offer_number' => 'OFF-PENDING-INDEX']);
        $robustaMarket = $this->offer($seller, $this->lot($seller), [
            'title' => 'Natural Robusta Screen 18',
            'metadata' => ['origin' => 'Ethiopia'],
        ]);
        $robusta = $this->offerRecord($buyer, $robustaMarket, [
            'offer_number' => 'OFF-PENDING-ROBUSTA',
            'crop_type' => 'Robusta',
        ]);
        $this->offerRecord($buyer, $market, ['offer_number' => 'OFF-OPEN-INDEX', 'status' => 'open']);

        $this->actingAs(User::factory()->create())->get(route('offers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Market/PendingOffersIndex')
                ->where('offers.total', 2)
                ->has('recommendedOffers', 2)
                ->where('recommendedOffers.0.id', $robusta->id)
                ->where('recommendedOffers.1.id', $pending->id)
                ->where('offers.data.0.id', $robusta->id)
                ->where('offers.data.0.origin', 'Ethiopia')
                ->where('offers.data.1.id', $pending->id)
                ->where('offers.data.1.reference', 'OFF-PENDING-INDEX')
                ->where('offers.data.1.market', 'Washed Arabica AA')
                ->where('offers.data.1.buyer', $buyer->name)
                ->where('offers.data.1.seller', $seller->name)
                ->where('offers.data.1.origin', 'Uganda')
                ->where('offers.data.1.status', 'pending')
                ->where('stats.count', 2)
                ->where('stats.arabica', 1)
                ->where('stats.robusta', 1)
                ->where('stats.origins', 2)
                ->where('stats.available', 2)
                ->where('marketInsights.0.label', 'Newly published offers')
                ->where('marketInsights.0.value', '2')
                ->where('marketInsights.1.label', 'Recently updated prices')
                ->where('marketInsights.2.label', 'Approaching expiry')
                ->where('marketInsights.3.label', 'Matches your sourcing needs')
                ->where('marketInsights.3.value', '—')
                ->where('marketInsights.5.label', 'Sufficient available quantity'));
    }

    public function test_offers_workspace_scopes_seller_inventory_and_private_negotiations_to_participants(): void
    {
        $seller = User::factory()->create(['first_name' => 'Offer', 'last_name' => 'Seller']);
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create(['first_name' => 'First', 'last_name' => 'Buyer']);
        $secondBuyer = User::factory()->create(['first_name' => 'Second', 'last_name' => 'Buyer']);
        $unrelatedBuyer = User::factory()->create();
        $offer = $this->offer($seller, $this->lot($seller, ['lot_number' => 'LOT-WORKSPACE-OWN', 'quality_score' => 86.5]));
        $this->offer($otherSeller, $this->lot($otherSeller, ['lot_number' => 'LOT-WORKSPACE-OTHER']));

        $firstRequest = $this->workspaceRequest($buyer, $offer, 'BRQ-WORKSPACE-FIRST');
        $secondRequest = $this->workspaceRequest($secondBuyer, $offer, 'BRQ-WORKSPACE-SECOND');
        LotRequestQuote::query()->create([
            'lot_request_id' => $firstRequest->id,
            'market_id' => $offer->id,
            'seller_user_id' => $seller->id,
            'submitted_by_user_id' => $seller->id,
            'quantity' => 20,
            'unit' => 'kg',
            'unit_price' => 4.75,
            'currency' => 'USD',
            'current_version' => 1,
            'status' => 'submitted',
        ]);

        $this->actingAs($seller)->get(route('offers.mine'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('view', 'mine')
                ->where('myOffers.total', 1)
                ->where('myOffers.data.0.id', $offer->id)
                ->where('stats.my_offers', 1));

        $this->actingAs($buyer)->get(route('offers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Market/PendingOffersIndex')
                ->where('offers.total', 0));

        $this->actingAs($buyer)->get(route('offers.enquiries'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('enquiries.total', 1)
                ->where('enquiries.data.0.id', $firstRequest->id)
                ->where('enquiries.data.0.participant', $seller->name)
                ->where('enquiries.data.0.awaiting_action', 'Review quotation')
                ->where('stats.open_enquiries', 1)
                ->where('stats.awaiting_response', 1));

        $this->actingAs($seller)->get(route('offers.enquiries', ['market_id' => $offer->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('enquiries.total', 2)
                ->where('enquiries.data.0.participant', $secondBuyer->name));

        $this->actingAs($seller)->get(route('offers.enquiries', ['search' => 'Second Buyer']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('enquiries.total', 1)
                ->where('enquiries.data.0.id', $secondRequest->id));

        $this->actingAs($unrelatedBuyer)->get(route('offers.enquiries'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('enquiries.total', 0));
    }

    public function test_offer_detail_shows_linked_coffee_and_seller_terms(): void
    {
        $seller = User::factory()->create(['first_name' => 'Offer', 'last_name' => 'Seller']);
        $lot = $this->lot($seller, [
            'lot_number' => 'LOT-OFFER-DETAIL',
            'year_of_harvest' => 2025,
            'quality_score' => 84.5,
            'moisture' => 11.2,
        ]);
        $offer = $this->offer($seller, $lot, [
            'delivery_location' => 'Mombasa',
            'incoterm' => 'fob',
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'commercial_notes' => 'Export packaging available.'],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('market-offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Market/OfferDetail')
                ->where('offer.lot_reference', 'LOT-OFFER-DETAIL')
                ->where('offer.available_quantity', 90)
                ->where('offer.seller', $seller->name)
                ->where('offer.delivery_location', 'Mombasa')
                ->where('offer.commercial_notes', 'Export packaging available.')
                ->where('offer.can_enquire', true));
    }

    public function test_authenticated_user_can_submit_terms_from_offer_profile_without_inventory_or_business_requirements(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $market = $this->offer($seller, $this->lot($seller, ['lot_number' => 'LOT-COUNTER-OFFER']));
        $offer = Offer::query()->create([
            'offer_number' => 'OFF-COUNTER-001',
            'user_id' => $seller->id,
            'market_id' => $market->id,
            'crop_type' => 'Arabica',
            'variety' => 'SL14',
            'grade' => 'AA',
            'quantity' => 100,
            'unit_price' => 5,
            'total_amount' => 500,
            'currency' => 'USD',
            'status' => 'open',
        ]);
        FobMetadata::query()->create([
            'slug' => 'fob-mombasa',
            'name' => 'FOB Mombasa',
            'port' => 'Mombasa',
            'country' => 'Kenya',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exchange/OfferProfile')
                ->where('offer.reference', 'OFF-COUNTER-001')
                ->where('offer.isSeller', false)
                ->where('offer.status', 'open')
                ->where('offer.quantityKg', 100)
                ->where('offer.unitPrice', 5)
                ->where('offer.totalAmount', 500)
                ->where('offer.market.availableQuantity', 90)
                ->where('offer.lot.lotNumber', 'LOT-COUNTER-OFFER')
                ->where('offer.updatedAt', $offer->updated_at->format('d M Y, H:i'))
                ->where('incoterms.0', 'FOB Mombasa'));

        $this->actingAs($buyer)
            ->post(route('exchange.offers.submit', $offer), [
                'quantity' => 75,
                'price' => 5.5,
                'incoterm' => 'FOB Mombasa',
                'message' => 'Ready for delivery in four weeks.',
            ])
            ->assertRedirect(route('offers.show', $offer))
            ->assertSessionHas('success', 'Your offer has been submitted for review.');

        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'user_id' => $buyer->id,
            'quantity' => 75,
            'unit_price' => 5.5,
            'incoterm' => 'FOB Mombasa',
            'status' => 'pending',
        ]);
    }

    public function test_buyer_submits_an_offer_linked_proposal_without_creating_a_purchase_request_or_reserving_stock(): void
    {
        Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_active' => true]);
        $seller = User::factory()->create(['trade_role' => 'seller']);
        $buyer = User::factory()->create(['trade_role' => 'buyer']);
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-REQUEST']);
        $market = $this->offer($seller, $lot);
        $offer = $this->offerRecord($buyer, $market);
        $conversation = NegotiationConversation::query()->create([
            'context_type' => $offer->getMorphClass(),
            'context_id' => $offer->id,
            'buyer_user_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'status' => 'open',
        ]);
        $submissionToken = (string) Str::uuid();

        $response = $this->actingAs($buyer)->postJson(route('offers.proposals.store', $offer), [
            'submission_token' => $submissionToken,
            'conversation_id' => $conversation->id,
            'quantity' => 20,
            'unit' => 'kg',
            'proposed_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'preferred_delivery_date' => now()->addDays(14)->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('message', 'Proposal submitted to the offer seller.')
            ->assertJsonPath('proposal.offer_id', $offer->id)
            ->assertJsonPath('proposal.market_id', $market->id)
            ->assertJsonPath('proposal.conversation_id', $conversation->id)
            ->assertJsonPath('proposal.status', 'pending');

        $proposal = OfferProposal::query()->firstOrFail();
        $this->assertSame((int) $buyer->id, (int) $proposal->buyer_user_id);
        $this->assertSame((int) $seller->id, (int) $proposal->seller_user_id);
        $this->assertSame('20.00', number_format((float) $proposal->quantity, 2, '.', ''));
        $this->assertDatabaseHas('offer_proposals', ['id' => $proposal->id, 'offer_id' => $offer->id, 'market_id' => $market->id]);
        $this->assertDatabaseHas('markets', ['id' => $market->id, 'available_quantity' => 90]);
        $this->assertDatabaseMissing('lot_requests', ['market_id' => $market->id]);
        $this->assertDatabaseMissing('orders', ['market_id' => $market->id]);
        $chatMessage = Chat::query()->where('offer_proposal_id', $proposal->id)->firstOrFail();
        $this->assertSame((int) $buyer->id, (int) $chatMessage->user_id);
        $this->assertSame((int) $conversation->id, (int) $chatMessage->negotiation_conversation_id);
        $this->assertSame('user', $chatMessage->role);
        $this->assertStringContainsString('Quantity: 20.00 kg', $chatMessage->message);
        $this->assertStringContainsString('Proposed price: USD 4.25 / kg', $chatMessage->message);
        $this->assertStringContainsString('Destination: Mombasa', $chatMessage->message);
        $this->assertStringContainsString('Preferred delivery date:', $chatMessage->message);
        $this->assertNotNull($conversation->fresh()->last_message_at);
        $this->actingAs($buyer)->postJson(route('offers.proposals.store', $offer), [
            'submission_token' => $submissionToken,
            'conversation_id' => $conversation->id,
            'quantity' => 20,
            'unit' => 'kg',
            'proposed_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'preferred_delivery_date' => now()->addDays(14)->toDateString(),
        ])->assertOk()->assertJsonPath('proposal.id', $proposal->id);
        $this->assertSame(1, OfferProposal::query()->count());
        $this->assertSame(1, Chat::query()->where('offer_proposal_id', $proposal->id)->count());

        $this->actingAs($buyer)->postJson(route('offers.proposals.store', $offer), [
            'submission_token' => (string) Str::uuid(),
            'conversation_id' => $conversation->id,
            'quantity' => 20,
            'unit' => 'kg',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'proposed_price', 'currency', 'destination', 'preferred_delivery_date',
        ]);

        $this->actingAs($buyer)->postJson(route('offers.proposals.store', $offer), [
            'submission_token' => (string) Str::uuid(),
            'conversation_id' => $conversation->id,
            'quantity' => 5,
            'unit' => 'kg',
            'proposed_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'preferred_delivery_date' => now()->addDays(14)->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $otherOffer = $this->offerRecord($buyer, $market, ['offer_number' => 'OFF-WRONG-CHAT-CONTEXT']);
        $otherConversation = NegotiationConversation::query()->create([
            'context_type' => $otherOffer->getMorphClass(),
            'context_id' => $otherOffer->id,
            'buyer_user_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'status' => 'open',
        ]);
        $wrongContextToken = (string) Str::uuid();

        $this->actingAs($buyer)->postJson(route('offers.proposals.store', $offer), [
            'submission_token' => $wrongContextToken,
            'conversation_id' => $otherConversation->id,
            'quantity' => 20,
            'unit' => 'kg',
            'proposed_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'preferred_delivery_date' => now()->addDays(14)->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('conversation_id');

        $this->assertDatabaseMissing('offer_proposals', ['submission_token' => $wrongContextToken]);
    }

    public function test_offer_profile_shows_all_linked_proposals_but_hides_other_buyer_names(): void
    {
        $seller = User::factory()->create(['trade_role' => 'seller', 'first_name' => 'Private', 'last_name' => 'Seller']);
        $buyerOne = User::factory()->create(['trade_role' => 'buyer', 'first_name' => 'Buyer', 'last_name' => 'One']);
        $buyerTwo = User::factory()->create(['trade_role' => 'buyer', 'first_name' => 'Buyer', 'last_name' => 'Two']);
        $outsider = User::factory()->create(['trade_role' => 'buyer']);
        $market = $this->offer($seller, $this->lot($seller, ['lot_number' => 'LOT-PRIVATE-PROPOSALS']));
        $offer = $this->offerRecord($buyerOne, $market);
        $conversationOne = NegotiationConversation::query()->create([
            'context_type' => $offer->getMorphClass(), 'context_id' => $offer->id,
            'buyer_user_id' => $buyerOne->id, 'seller_user_id' => $seller->id, 'status' => 'open',
        ]);
        $conversationTwo = NegotiationConversation::query()->create([
            'context_type' => $offer->getMorphClass(), 'context_id' => $offer->id,
            'buyer_user_id' => $buyerTwo->id, 'seller_user_id' => $seller->id, 'status' => 'open',
        ]);

        foreach ([[$buyerOne, $conversationOne, 'PROP-PRIVATE-ONE', 4.25], [$buyerTwo, $conversationTwo, 'PROP-PRIVATE-TWO', 4.5]] as [$buyer, $conversation, $reference, $price]) {
            OfferProposal::query()->create([
                'proposal_number' => $reference,
                'submission_token' => (string) Str::uuid(),
                'offer_id' => $offer->id,
                'market_id' => $market->id,
                'negotiation_conversation_id' => $conversation->id,
                'buyer_user_id' => $buyer->id,
                'seller_user_id' => $seller->id,
                'quantity' => 20,
                'unit' => 'kg',
                'proposed_price' => $price,
                'currency' => 'USD',
                'destination' => 'Mombasa',
                'preferred_delivery_date' => now()->addDays(14)->toDateString(),
                'status' => 'pending',
                'submitted_at' => now(),
            ]);
        }

        $otherOffer = $this->offerRecord($buyerTwo, $market, ['offer_number' => 'OFF-OTHER-PROPOSAL']);
        OfferProposal::query()->create([
            'proposal_number' => 'PROP-OTHER-OFFER',
            'submission_token' => (string) Str::uuid(),
            'offer_id' => $otherOffer->id,
            'market_id' => $market->id,
            'buyer_user_id' => $buyerTwo->id,
            'seller_user_id' => $seller->id,
            'quantity' => 15,
            'unit' => 'kg',
            'proposed_price' => 4.1,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'preferred_delivery_date' => now()->addDays(14)->toDateString(),
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($seller)->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offer.negotiationHistory', 2)
                ->where('offer.negotiationHistory.0.reference', 'PROP-PRIVATE-ONE')
                ->where('offer.negotiationHistory.1.reference', 'PROP-PRIVATE-TWO')
                ->where('offer.negotiationHistory.0.participant', 'Buyer proposal')
                ->where('offer.negotiationHistory.1.participant', 'Buyer proposal'));

        $this->actingAs($buyerOne)->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversationId', $conversationOne->id)
                ->has('offer.negotiationHistory', 2)
                ->where('offer.negotiationHistory.0.reference', 'PROP-PRIVATE-ONE')
                ->where('offer.negotiationHistory.0.participant', 'Your proposal · Buyer One')
                ->where('offer.negotiationHistory.1.reference', 'PROP-PRIVATE-TWO')
                ->where('offer.negotiationHistory.1.participant', 'Buyer proposal'));

        $this->actingAs($outsider)->get(route('offers.show', $offer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offer.negotiationHistory', 2)
                ->where('offer.negotiationHistory.0.participant', 'Buyer proposal')
                ->where('offer.negotiationHistory.1.participant', 'Buyer proposal'));
    }

    public function test_market_offer_detail_shows_all_linked_proposals_without_other_buyer_names(): void
    {
        $seller = User::factory()->create(['trade_role' => 'seller']);
        $buyerOne = User::factory()->create(['trade_role' => 'buyer', 'first_name' => 'Buyer', 'last_name' => 'One']);
        $buyerTwo = User::factory()->create(['trade_role' => 'buyer', 'first_name' => 'Buyer', 'last_name' => 'Two']);
        $outsider = User::factory()->create(['trade_role' => 'buyer']);
        $market = $this->offer($seller, $this->lot($seller, ['lot_number' => 'LOT-MARKET-PROPOSALS']));
        $offerOne = $this->offerRecord($buyerOne, $market);
        $offerTwo = $this->offerRecord($buyerTwo, $market);

        foreach ([[$buyerOne, $offerOne, 'PROP-MARKET-ONE'], [$buyerTwo, $offerTwo, 'PROP-MARKET-TWO']] as [$buyer, $offer, $reference]) {
            OfferProposal::query()->create([
                'proposal_number' => $reference,
                'submission_token' => (string) Str::uuid(),
                'offer_id' => $offer->id,
                'market_id' => $market->id,
                'buyer_user_id' => $buyer->id,
                'seller_user_id' => $seller->id,
                'quantity' => 20,
                'unit' => 'kg',
                'proposed_price' => 4.25,
                'currency' => 'USD',
                'destination' => 'Mombasa',
                'preferred_delivery_date' => now()->addDays(14)->toDateString(),
                'status' => 'pending',
                'submitted_at' => now(),
            ]);
        }

        $this->actingAs($seller)->get(route('market-offers.show', $market))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offer.proposal_history', 2)
                ->where('offer.proposal_history.0.reference', 'PROP-MARKET-ONE')
                ->where('offer.proposal_history.0.participant', 'Buyer proposal'));

        $this->actingAs($buyerOne)->get(route('market-offers.show', $market))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offer.proposal_history', 2)
                ->where('offer.proposal_history.0.participant', 'Your proposal · Buyer One')
                ->where('offer.proposal_history.1.participant', 'Buyer proposal'));

        $this->actingAs($outsider)->get(route('market-offers.show', $market))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offer.proposal_history', 2)
                ->where('offer.proposal_history.0.participant', 'Buyer proposal')
                ->where('offer.proposal_history.1.participant', 'Buyer proposal'));
    }

    public function test_expired_offer_is_rejected_for_new_purchase_enquiries(): void
    {
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-EXPIRED']);
        $offer = $this->offer($seller, $lot, [
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'offer_expires_at' => now()->subDay()->toDateString()],
        ]);

        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $offer->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
        ])->assertSessionHasErrors('market_id');

        $this->actingAs($buyer)->post(route('checkout.items.store'), [
            'cartable_type' => 'market',
            'cartable_id' => $offer->id,
            'quantity' => 20,
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('lot_requests', ['market_id' => $offer->id]);
        $this->assertSame(0.0, app(\App\Services\MarketService::class)->availableListingQuantity($offer->fresh()));
    }

    public function test_ineligible_physical_lot_is_not_discoverable_or_open_to_new_enquiries(): void
    {
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-DEPLETED', 'status' => 'depleted']);
        $offer = $this->offer($seller, $lot);

        $this->actingAs($buyer)->get(route('offers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('offers.total', 0));
        $this->actingAs($buyer)->get(route('market-offers.show', $offer))->assertNotFound();
        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $offer->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
        ])->assertSessionHasErrors('market_id');

        $this->assertDatabaseMissing('lot_requests', ['market_id' => $offer->id]);
        $this->assertSame(0.0, app(\App\Services\MarketService::class)->availableListingQuantity($offer->fresh()));
    }

    public function test_ineligible_or_foreign_lots_cannot_be_published(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $depletedLot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-UNSELLABLE', 'status' => 'depleted']);
        $readyLot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-FOREIGN']);
        $commercialTerms = [
            'title' => 'Coffee offer',
            'quantity' => 50,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.5,
        ];

        foreach ([[$depletedLot, $seller], [$readyLot, $otherSeller]] as [$lot, $publisher]) {
            try {
                app(LotService::class)->publish($lot, $publisher, $commercialTerms);
                $this->fail('An ineligible or unowned lot must not be published.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('lot', $exception->errors());
            }
        }

        $this->assertDatabaseCount('markets', 0);
    }

    public function test_independent_buyers_can_enquire_without_closing_or_reserving_the_offer(): void
    {
        Queue::fake();
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        $seller = User::factory()->create();
        $firstBuyer = User::factory()->create();
        $secondBuyer = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-MULTI-BUYER']);
        $offer = $this->offer($seller, $lot);

        foreach ([$firstBuyer, $secondBuyer] as $buyer) {
            $this->actingAs($buyer)->post(route('buyer-requests.store'), [
                'submission_token' => (string) Str::uuid(),
                'market_id' => $offer->id,
                'crop_type' => 'Arabica',
                'quantity' => 20,
                'unit' => 'kg',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(2, LotRequest::query()->where('market_id', $offer->id)->count());
        $this->assertDatabaseHas('markets', ['id' => $offer->id, 'status' => 'live', 'available_quantity' => 90, 'reserved_quantity' => 10]);
    }

    public function test_only_the_listing_seller_can_withdraw_an_offer_and_history_is_retained(): void
    {
        Queue::fake();
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-WITHDRAW']);
        $offer = $this->offer($seller, $lot);
        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $offer->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
        ])->assertSessionHasNoErrors();
        $purchaseRequest = LotRequest::query()->where('market_id', $offer->id)->firstOrFail();

        $this->actingAs($other)->post(route('offers.withdraw', $offer))->assertForbidden();
        $this->assertDatabaseHas('markets', ['id' => $offer->id, 'status' => 'live']);

        $this->actingAs($seller)->post(route('offers.withdraw', $offer))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('markets', ['id' => $offer->id, 'status' => 'withdrawn', 'lot_id' => $lot->id]);
        $this->assertDatabaseHas('lots', ['id' => $lot->id]);
        $this->actingAs($buyer)->get(route('market-offers.show', $offer))->assertNotFound();
        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $offer->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
        ])->assertSessionHasErrors('market_id');
        $this->assertSame('published', $purchaseRequest->fresh()->status);
        $this->assertDatabaseHas('lot_request_activities', [
            'lot_request_id' => $purchaseRequest->id,
            'event_type' => 'offer_withdrawn',
            'actor_user_id' => $seller->id,
        ]);
        $this->assertDatabaseHas('lot_request_event_deliveries', [
            'lot_request_activity_id' => LotRequestActivity::query()->where('lot_request_id', $purchaseRequest->id)->where('event_type', 'offer_withdrawn')->value('id'),
            'user_id' => $buyer->id,
            'channel' => 'in_app',
        ]);
        $this->assertSame('90.00', (string) $offer->fresh()->available_quantity);
        $this->assertSame('10.00', (string) $offer->fresh()->reserved_quantity);
        $this->assertSame(0, \App\Models\Order::query()->count());
    }

    public function test_listing_term_changes_keep_a_commercial_snapshot_and_cannot_exceed_lot_stock(): void
    {
        $seller = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-TERMS']);
        $offer = $this->offer($seller, $lot);

        $this->actingAs($seller)->patch(route('market.update', $offer), [
            'name' => 'Updated coffee offer',
            'origin' => 'Uganda',
            'type' => 'Arabica',
            'process' => 'Washed',
            'price_per_kg' => 5.25,
            'quantity' => 100,
            'notes' => 'Updated commercial notes.',
        ])->assertSessionHasNoErrors();

        $offer->refresh();
        $history = $offer->metadata['commercial_terms_history'];
        $this->assertCount(1, $history);
        $this->assertSame(4.5, $history[0]['terms']['price_per_unit']);
        $this->assertSame(100.0, (float) $history[0]['terms']['quantity']);
        $this->assertSame(5.25, (float) $offer->price_per_unit);
        $this->actingAs(User::factory()->create())->get(route('market-offers.show', $offer))
            ->assertInertia(fn (Assert $page) => $page->where('offer.terms_history.0.terms.price_per_unit', 4.5));

        $this->actingAs($seller)->patch(route('market.update', $offer), [
            'name' => 'Updated coffee offer',
            'origin' => 'Uganda',
            'type' => 'Arabica',
            'process' => 'Washed',
            'price_per_kg' => 5.25,
            'quantity' => 101,
            'notes' => 'Updated commercial notes.',
        ])->assertSessionHasErrors('quantity');
    }

    private function lot(User $seller, array $overrides = []): Lot
    {
        return Lot::query()->create(array_merge([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-OFFER-'.strtoupper(Str::random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 100,
            'status' => 'ready',
            'origin' => 'Uganda',
            'region' => 'Central',
            'variety' => 'Arabica',
        ], $overrides));
    }

    private function offer(User $seller, ?Lot $lot, array $overrides = []): Market
    {
        return Market::query()->create(array_merge([
            'lot_id' => $lot?->id,
            'user_id' => $seller->id,
            'title' => $lot?->lot_name ?: ($lot?->lot_number ?: 'Test offer'),
            'quantity' => 100,
            'available_quantity' => 90,
            'reserved_quantity' => 10,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.5,
            'pricing_type' => 'negotiable',
            'minimum_order_quantity' => 10,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Washed'],
        ], $overrides));
    }

    private function offerRecord(User $buyer, Market $market, array $overrides = []): Offer
    {
        return Offer::query()->create(array_merge([
            'offer_number' => 'OFF-'.strtoupper(Str::random(8)),
            'user_id' => $buyer->id,
            'market_id' => $market->id,
            'crop_type' => 'Arabica',
            'variety' => 'Bourbon',
            'grade' => 'AA',
            'quantity' => 25,
            'unit_price' => 4.5,
            'total_amount' => 112.5,
            'currency' => 'USD',
            'incoterm' => 'FOB Mombasa',
            'status' => 'pending',
        ], $overrides));
    }

    private function workspaceRequest(User $buyer, Market $offer, string $reference): LotRequest
    {
        return LotRequest::query()->create([
            'user_id' => $buyer->id,
            'created_by_user_id' => $buyer->id,
            'market_id' => $offer->id,
            'request_number' => $reference,
            'submission_token' => (string) Str::uuid(),
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
            'target_price' => 4.5,
            'currency' => 'USD',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }
}
