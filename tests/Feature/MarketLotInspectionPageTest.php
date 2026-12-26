<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\Market;
use App\Models\Order;
use App\Models\OrderInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketLotInspectionPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_inspection_route_uses_market_id_and_loads_only_its_linked_physical_lot(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $this->createLot($seller, ['lot_number' => 'LOT-DECOY']);
        $lot = $this->createLot($seller, ['lot_number' => 'LOT-INSPECT-1', 'variety' => 'SL14']);
        $listing = $this->createListing($seller, $lot);

        $this->actingAs($buyer)->get(route('inspection.listing', $listing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exchange/LotInspectionPage')
                ->where('listing.id', $listing->id)
                ->where('listing.reference', $listing->lot_code)
                ->where('lot.id', $lot->id)
                ->where('lot.reference', 'LOT-INSPECT-1')
                ->where('lot.variety', 'SL14')
                ->where('listing.available_quantity', 42)
                ->where('canEnquire', true)
                ->has('traceability', 2)
                ->has('farmDetails', 0));

        $this->assertSame('/inspection/'.$listing->id, route('inspection.listing', $listing->id, false));
    }

    public function test_buy_page_uses_market_listing_id_and_loads_its_listing_and_linked_lot(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['first_name' => 'Seller', 'last_name' => 'One']);
        $decoy = $this->createLot($seller, ['lot_number' => 'LOT-BUY-DECOY']);
        $lot = $this->createLot($seller, ['lot_number' => 'LOT-BUY-1', 'variety' => 'SL14']);
        $listing = $this->createListing($seller, $lot, [
            'quantity' => 80,
            'available_quantity' => 31,
            'reserved_quantity' => 49,
            'minimum_order_quantity' => 12,
            'delivery_location' => 'Mombasa',
            'delivery_terms' => 'FOB Mombasa terminal',
            'delivery_method' => 'Sea freight',
            'incoterm' => 'FOB',
        ]);

        $this->actingAs($buyer)->get(route('buy.listing', $listing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Buy/BuyerPage')
                ->where('listing.id', $listing->id)
                ->where('listing.reference', $listing->lot_code)
                ->where('listing.available_quantity', 31)
                ->where('listing.minimum_order_quantity', 12)
                ->where('listing.origin', 'Uganda')
                ->where('listing.delivery_location', 'Mombasa')
                ->where('listing.delivery_terms', 'FOB Mombasa terminal')
                ->where('listing.delivery_method', 'Sea freight')
                ->where('listing.incoterm', 'FOB')
                ->where('lot.reference', 'LOT-BUY-1')
                ->where('lot.variety', 'SL14')
                ->where('seller.name', $seller->name)
                ->where('canSubmit', true));

        $this->assertNotSame((int) $decoy->id, (int) $listing->lot_id);
        $this->assertSame('/buy/'.$listing->id, route('buy.listing', $listing->id, false));
        $this->actingAs($buyer)->get('/buy/99999999')->assertNotFound();
    }

    public function test_buy_page_allows_live_listing_without_lot_or_available_stock_but_blocks_its_owner(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $unlinked = $this->createListing($seller, null);

        $this->actingAs($buyer)->get(route('buy.listing', $unlinked->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listing.id', $unlinked->id)
                ->where('lot', null)
                ->where('canSubmit', true));

        $unlinked->update(['available_quantity' => 0, 'metadata' => ['offer_expires_at' => now()->subDay()->toDateString()]]);
        $this->actingAs($buyer)->get(route('buy.listing', $unlinked->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canSubmit', true));

        $lot = $this->createLot($seller);
        $listing = $this->createListing($seller, $lot);
        $this->actingAs($seller)->get(route('buy.listing', $listing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canSubmit', false)
                ->where('unavailableReason', 'You cannot submit a purchase request to your own listing.'));
    }

    public function test_buy_page_adds_selected_listing_to_cart_then_uses_existing_purchase_request_flow(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $lot = $this->createLot($seller);
        $listing = $this->createListing($seller, $lot, [
            'quantity' => 90,
            'available_quantity' => 42,
            'minimum_order_quantity' => 10,
            'price_per_unit' => 4.8,
        ]);
        CropVarietyMetadata::query()->create(['name' => 'Arabica', 'slug' => 'arabica', 'is_active' => true]);
        Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'sort_order' => 1, 'is_active' => true]);

        $this->actingAs($buyer)->get(route('buy.listing', $listing->id))->assertOk();
        $reservedBefore = (float) $listing->reserved_quantity;
        $availableBefore = (float) $listing->available_quantity;
        $this->actingAs($buyer)->post(route('checkout.items.store'), [
            'cartable_type' => 'market',
            'cartable_id' => $listing->id,
            'quantity' => 20,
            'submission_token' => (string) Str::uuid(),
            'requirements' => ['crop_type' => 'Arabica', 'destination' => 'Mombasa'],
        ])->assertRedirect();

        $this->assertSame(0, LotRequest::query()->where('market_id', $listing->id)->count(), 'Adding a listing to cart must not notify a seller or create a purchase request.');
        $this->assertSame($reservedBefore, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame($availableBefore, (float) $listing->fresh()->available_quantity);
        $this->actingAs($buyer)->post(route('checkout.requests.store'), ['confirm_terms' => true])->assertRedirect();

        $request = LotRequest::query()->where('market_id', $listing->id)->firstOrFail();
        $this->assertSame((int) $listing->id, (int) $request->market_id);
        $this->assertSame((int) $buyer->id, (int) $request->created_by_user_id);
        $this->assertSame((int) $seller->id, (int) $request->market->user_id);
        $this->assertSame('20.00', number_format((float) $request->quantity, 2, '.', ''));
        $this->assertSame('4.80', number_format((float) $request->target_price, 2, '.', ''));
        $this->assertSame('Mombasa', $request->destination);
        $this->assertSame(0, Order::query()->count(), 'A purchase request must not create an order before the quotation and agreement workflow.');
        $this->assertSame($reservedBefore, (float) $listing->fresh()->reserved_quantity, 'A purchase request must not reserve listing stock.');
        $this->assertSame($availableBefore, (float) $listing->fresh()->available_quantity, 'A purchase request must not reduce listing availability.');

        $this->actingAs($buyer)->from(route('buy.listing', $listing->id))->post(route('checkout.items.store'), [
            'cartable_type' => 'market', 'cartable_id' => $listing->id, 'quantity' => 43,
        ])->assertRedirect(route('checkout.index'));
        $this->assertSame(1, LotRequest::query()->where('market_id', $listing->id)->count());
        $this->assertSame(0, Order::query()->count());
        $this->assertSame($reservedBefore, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame($availableBefore, (float) $listing->fresh()->available_quantity);
    }

    public function test_live_unavailable_or_unlinked_listings_still_accept_purchase_enquiries(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $unlinked = $this->createListing($seller, null);
        $unlinkedResponse = $this->actingAs($buyer)->get(route('inspection.listing', $unlinked->id));
        $unlinkedResponse->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Exchange/LotInspectionPage')
            ->where('listing.id', $unlinked->id)
            ->where('lot', null)
            ->where('canEnquire', true));

        $lot = $this->createLot($seller);
        $unavailable = $this->createListing($seller, $lot, ['available_quantity' => 0]);
        $this->actingAs($buyer)->get(route('inspection.listing', $unavailable->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listing.available_quantity', 0)
                ->where('canEnquire', true));
    }

    public function test_private_or_non_live_listings_cannot_be_inspected(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $lot = $this->createLot($seller);

        foreach ([['is_public' => false], ['status' => 'withdrawn']] as $changes) {
            $listing = $this->createListing($seller, $lot, $changes);
            $this->actingAs($buyer)->get(route('inspection.listing', $listing->id))->assertNotFound();
        }
        $this->actingAs($buyer)->get('/inspection/99999999')->assertNotFound();
    }

    public function test_inspection_history_is_limited_to_trade_participants(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $seller = User::factory()->create();
        $lot = $this->createLot($seller);
        $listing = $this->createListing($seller, $lot);
        $order = Order::query()->create([
            'order_number' => 'CEX-'.strtoupper(Str::random(8)),
            'type' => 'coffee_exchange_trade',
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'market_id' => $listing->id,
            'lot_request_id' => null,
            'purchase_agreement_id' => null,
            'unit' => 'kg',
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit_price' => 4.25,
            'total_amount' => 85,
            'currency' => 'USD',
            'status' => 'confirmed',
        ]);
        OrderInspection::query()->create([
            'order_id' => $order->id,
            'requested_by' => $seller->id,
            'status' => 'pending',
            'findings' => 'Private trade inspection finding.',
        ]);

        $this->actingAs($otherBuyer)->get(route('inspection.listing', $listing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('inspections', 0));

        $this->actingAs($buyer)->get(route('inspection.listing', $listing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('inspections', 1)
                ->where('inspections.0.findings', 'Private trade inspection finding.')
                ->where('inspections.0.reference', $order->order_number));
    }

    public function test_inspection_enquiry_creates_listing_specific_request_with_buyer_proposed_terms(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $lot = $this->createLot($seller);
        $listing = $this->createListing($seller, $lot, [
            'quantity' => 90,
            'available_quantity' => 42,
            'minimum_order_quantity' => 10,
            'price_per_unit' => 4.8,
        ]);
        CropVarietyMetadata::query()->create(['name' => 'Arabica', 'slug' => 'arabica', 'is_active' => true]);
        Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'sort_order' => 1, 'is_active' => true]);

        $this->actingAs($buyer)->post(route('buyer-requests.store'), [
            'submission_token' => (string) Str::uuid(),
            'market_id' => $listing->id,
            'crop_type' => 'Arabica',
            'quantity' => 20,
            'unit' => 'kg',
            'target_price' => 4.25,
            'currency' => 'USD',
            'destination' => 'Mombasa',
            'notes' => 'Please confirm export packaging.',
        ])->assertRedirect();

        $request = LotRequest::query()->where('market_id', $listing->id)->firstOrFail();
        $this->assertSame((int) $listing->id, (int) $request->market_id);
        $this->assertSame((int) $buyer->id, (int) $request->created_by_user_id);
        $this->assertSame('20.00', number_format((float) $request->quantity, 2, '.', ''));
        $this->assertSame('4.25', number_format((float) $request->target_price, 2, '.', ''));
        $this->assertSame('USD', $request->currency);
        $this->assertSame('Mombasa', $request->destination);
        $this->assertSame('Please confirm export packaging.', $request->notes);
        $this->assertDatabaseHas('lot_request_event_deliveries', [
            'user_id' => $seller->id,
            'channel' => 'in_app',
        ]);

        foreach ([5, 43] as $quantity) {
            $this->actingAs($buyer)->post(route('buyer-requests.store'), [
                'submission_token' => (string) Str::uuid(),
                'market_id' => $listing->id,
                'crop_type' => 'Arabica',
                'quantity' => $quantity,
                'unit' => 'kg',
            ])->assertRedirect();
        }
        $this->assertSame(3, LotRequest::query()->where('market_id', $listing->id)->count());
    }

    private function createLot(User $seller, array $overrides = []): Lot
    {
        return Lot::query()->create(array_merge([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-'.strtoupper(Str::random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 6000,
            'status' => 'ready',
            'origin' => 'Uganda',
            'region' => 'Central',
            'variety' => 'Arabica',
            'moisture' => 11.2,
            'defects_percentage' => 2.1,
        ], $overrides));
    }

    private function createListing(User $seller, ?Lot $lot, array $overrides = []): Market
    {
        return Market::query()->create(array_merge([
            'lot_id' => $lot?->id,
            'user_id' => $seller->id,
            'lot_code' => 'LIST-'.strtoupper(Str::random(8)),
            'title' => 'Uganda AA Washed',
            'description' => 'Export-ready coffee',
            'quantity' => 100,
            'available_quantity' => 42,
            'reserved_quantity' => 58,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.8,
            'minimum_order_quantity' => 10,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Washed'],
        ], $overrides));
    }
}
