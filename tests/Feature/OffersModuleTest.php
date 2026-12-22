<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\FobMetadata;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestQuote;
use App\Models\Market;
use App\Models\Offer;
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

    public function test_offer_buyer_enquiry_reuses_listing_specific_purchase_request_workflow(): void
    {
        Queue::fake();
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_active' => true]);
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $lot = $this->lot($seller, ['lot_number' => 'LOT-OFFER-REQUEST']);
        $offer = $this->offer($seller, $lot);

        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $offer->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
            'target_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'notes' => 'Please confirm packaging.',
        ])->assertSessionHasNoErrors();

        $request = LotRequest::query()->where('market_id', $offer->id)->firstOrFail();
        $this->assertSame((int) $buyer->id, (int) $request->created_by_user_id);
        $this->assertSame('20.00', number_format((float) $request->quantity, 2, '.', ''));
        $this->assertDatabaseHas('lot_requests', ['id' => $request->id, 'market_id' => $offer->id]);
        $this->assertDatabaseHas('markets', ['id' => $offer->id, 'available_quantity' => 90]);
        $this->assertDatabaseMissing('orders', ['market_id' => $offer->id]);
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
