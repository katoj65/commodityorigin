<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessProfile;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\Market;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Offer;
use App\Models\Batch;
use App\Models\FarmCollection;
use App\Models\Farm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardRoleRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_system_role_renders_the_admin_dashboard_at_dashboard_route(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'trade_role' => 'buyer',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboards/Admin'));
    }

    public function test_buyer_trade_role_renders_the_buyer_dashboard_at_dashboard_route(): void
    {
        $buyer = User::factory()->create([
            'role' => 'user',
            'trade_role' => 'buyer',
        ]);

        $this->actingAs($buyer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboards/Buyer'));
    }

    public function test_seller_trade_role_renders_the_seller_dashboard_at_dashboard_route(): void
    {
        $seller = User::factory()->create([
            'role' => 'user',
            'trade_role' => 'seller',
        ]);

        $this->actingAs($seller)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboards/Seller'));
    }

    public function test_seller_dashboard_counts_only_the_logged_in_users_inventory_and_offers(): void
    {
        $seller = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        $other = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        foreach ([$seller, $other] as $owner) {
            $farm = Farm::query()->create(['user_id' => $owner->id, 'name' => 'Dashboard Farm']);
            FarmCollection::query()->create(['user_id' => $owner->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-DASH-'.Str::random(8), 'status' => 'pending', 'collection_date' => now()->toDateString(), 'coffee_type' => 'Arabica', 'quantity' => 100, 'unit' => 'kg']);
            Batch::query()->create(['user_id' => $owner->id, 'batch_number' => 'BATCH-DASH-'.Str::random(8), 'warehouse_location' => 'Kampala', 'quantity' => 1, 'weight' => 60]);
            Lot::query()->create(['user_id' => $owner->id, 'lot_number' => 'LOT-DASH-'.Str::random(8), 'process' => 'Washed', 'grade' => 'A1', 'quantity_bags' => 1, 'bag_weight_kg' => 60, 'net_weight_kg' => 60, 'status' => 'draft']);
            Offer::query()->create(['offer_number' => 'OFR-DASH-'.Str::random(8), 'user_id' => $owner->id, 'crop_type' => 'Arabica', 'quantity' => 60, 'unit_price' => 5, 'total_amount' => 300, 'currency' => 'USD', 'status' => 'pending']);
        }

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Seller')
                ->where('workspaceStats.farm_collections', 1)
                ->where('workspaceStats.batches', 1)
                ->where('workspaceStats.lots', 1)
                ->where('workspaceStats.offers', 1));
    }

    public function test_combined_trade_role_uses_the_general_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'trade_role' => 'buyer_seller',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('GeneralDashboard'));
    }

    public function test_buyer_summary_uses_requests_quotes_purchases_and_available_market_lots(): void
    {
        $buyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        $otherBuyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);
        $otherSeller = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);

        $request = LotRequest::query()->create([
            'user_id' => $buyer->id,
            'created_by_user_id' => $buyer->id,
            'crop_type' => 'Arabica',
            'quantity' => 1000,
            'unit' => 'kg',
            'status' => 'published',
            'request_number' => 'BRQ-'.strtoupper(Str::random(8)),
            'submission_token' => (string) Str::uuid(),
            'published_at' => now(),
        ]);

        $otherRequest = LotRequest::query()->create([
            'user_id' => $otherBuyer->id,
            'created_by_user_id' => $otherBuyer->id,
            'crop_type' => 'Robusta',
            'quantity' => 500,
            'unit' => 'kg',
            'status' => 'published',
            'request_number' => 'BRQ-'.strtoupper(Str::random(8)),
            'submission_token' => (string) Str::uuid(),
            'published_at' => now(),
        ]);

        $sellerBusiness = BusinessProfile::query()->create([
            'user_id' => $seller->id,
            'business_name' => 'Seller One',
        ]);
        $otherSellerBusiness = BusinessProfile::query()->create([
            'user_id' => $otherSeller->id,
            'business_name' => 'Seller Two',
        ]);

        foreach ([[$request, $sellerBusiness, $seller], [$otherRequest, $otherSellerBusiness, $otherSeller]] as [$targetRequest, $business, $quoteSeller]) {
            LotRequestQuote::query()->create([
                'lot_request_id' => $targetRequest->id,
                'business_profile_id' => $business->id,
                'seller_user_id' => $quoteSeller->id,
                'submitted_by_user_id' => $quoteSeller->id,
                'quantity' => 100,
                'unit' => 'kg',
                'unit_price' => 4.25,
                'currency' => 'USD',
                'status' => 'submitted',
            ]);
        }

        $tradeOrder = Order::query()->create([
            'order_reference' => 'CEX-'.strtoupper(Str::random(8)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'total_amount' => 85,
            'currency' => 'USD',
            'status' => 'confirmed',
        ]);

        $marketLot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-DASH-'.strtoupper(Str::random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 6000,
            'status' => 'ready',
            'origin' => 'Uganda',
            'region' => 'Central',
            'variety' => 'Arabica',
        ]);
        $olderListing = Market::query()->create([
            'lot_id' => $marketLot->id,
            'user_id' => $seller->id,
            'title' => $marketLot->lot_number,
            'quantity' => 6000,
            'available_quantity' => 6000,
            'reserved_quantity' => 0,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.25,
            'pricing_type' => 'negotiable',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda'],
            'created_at' => '2026-01-01 10:00:00',
        ]);
        OrderItem::query()->create([
            'order_id' => $tradeOrder->id,
            'market_id' => $olderListing->id,
            'lot_id' => $marketLot->id,
            'quantity' => 20,
            'unit' => 'kg',
            'unit_price' => 4.25,
            'subtotal' => 85,
        ]);

        $newerLot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-DASH-'.strtoupper(Str::random(8)),
            'process' => 'Natural',
            'grade' => 'A',
            'quantity_bags' => 40,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 2400,
            'status' => 'ready',
            'origin' => 'Uganda',
            'region' => 'Eastern',
            'variety' => 'Robusta',
        ]);
        $newerListing = Market::query()->create([
            'lot_id' => $newerLot->id,
            'user_id' => $seller->id,
            'title' => $newerLot->lot_number,
            'quantity' => 2400,
            'available_quantity' => 1800,
            'reserved_quantity' => 600,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.10,
            'pricing_type' => 'fixed',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta', 'origin' => 'Uganda'],
            'created_at' => '2026-01-02 10:00:00',
        ]);

        $mismatchedLot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-DASH-'.strtoupper(Str::random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 6000,
            'status' => 'ready',
            'origin' => 'Uganda',
            'region' => 'Central',
            'variety' => 'Arabica',
        ]);
        $ownershipMismatchListing = Market::query()->create([
            'lot_id' => $mismatchedLot->id,
            'user_id' => $otherSeller->id,
            'title' => 'Live listing with mismatched lot owner',
            'quantity' => 6000,
            'available_quantity' => 6000,
            'reserved_quantity' => 0,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.25,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda'],
        ]);

        Market::query()->create([
            'lot_id' => $marketLot->id,
            'user_id' => $seller->id,
            'title' => 'Withdrawn dashboard listing',
            'quantity' => 6000,
            'available_quantity' => 6000,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.25,
            'status' => 'withdrawn',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda'],
        ]);

        $this->actingAs($buyer)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Buyer')
                ->has('dataRefreshedAt')
                ->where('dataRefreshedAt', fn ($value) => is_string($value) && str_contains($value, 'T'))
                ->where('summaryStats.sourcingRequests', 1)
                ->where('summaryStats.quotationsReceived', 1)
                ->where('summaryStats.activePurchases', 1)
                ->where('summaryStats.marketCoffeeLots', 3)
                ->where('coffeeDiscovery.total', 3)
                ->where('coffeeDiscovery.data.0.id', $ownershipMismatchListing->id)
                ->where('coffeeDiscovery.data.0.can_buy', true)
                ->where('coffeeDiscovery.data.1.id', $newerListing->id)
                ->where('coffeeDiscovery.data.1.quantity', 2400)
                ->where('coffeeDiscovery.data.2.id', $olderListing->id));
    }

    public function test_buyer_dashboard_lists_only_the_users_lots_including_non_listing_ready_statuses(): void
    {
        $buyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);
        $otherUser = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        $inventory = Inventory::query()->create([
            'user_id' => $buyer->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);
        $readyLot = $this->createDashboardLot($buyer, $inventory->id, 'listing_ready');
        $pendingLot = $this->createDashboardLot($buyer, $inventory->id, 'draft');
        $this->createDashboardLot($otherUser, null, 'listing_ready');

        $this->actingAs($buyer)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Buyer')
                ->where('inventoryActive', true)
                ->has('myLots', 2)
                ->where('myLots.0.id', $pendingLot->id)
                ->where('myLots.0.status', 'draft')
                ->where('myLots.1.id', $readyLot->id)
                ->where('myLots.1.status', 'listing_ready'));
    }

    public function test_buyer_dashboard_reports_inventory_activation_state_when_no_lots_exist(): void
    {
        $inactiveBuyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);

        $this->actingAs($inactiveBuyer)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Buyer')
                ->where('inventoryActive', false)
                ->has('myLots', 0));

        $activeBuyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);
        Inventory::query()->create([
            'user_id' => $activeBuyer->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->actingAs($activeBuyer)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Buyer')
                ->where('inventoryActive', true)
                ->has('myLots', 0));
    }

    public function test_buyer_dashboard_shows_pending_offers_including_the_signed_in_users_own_offer(): void
    {
        $buyer = User::factory()->create(['role' => 'user', 'trade_role' => 'buyer']);
        $otherUser = User::factory()->create(['role' => 'user', 'trade_role' => 'seller']);
        $market = Market::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Bugisu Arabica lot',
            'quantity' => 800,
            'available_quantity' => 800,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 5.10,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['origin' => 'Mbale, Eastern'],
        ]);

        $ownPendingOffer = Offer::query()->create([
            'offer_number' => 'OFF-DASH-OWN',
            'user_id' => $buyer->id,
            'crop_type' => 'Robusta',
            'variety' => 'Nganda',
            'grade' => 'Screen 18',
            'quantity' => 1200,
            'unit_price' => 4.25,
            'total_amount' => 5100,
            'currency' => 'USD',
            'incoterm' => 'FOB Mombasa',
            'status' => 'pending',
        ]);
        $otherPendingOffer = Offer::query()->create([
            'offer_number' => 'OFF-DASH-OTHER',
            'user_id' => $otherUser->id,
            'market_id' => $market->id,
            'crop_type' => 'Arabica',
            'variety' => 'Bugisu',
            'grade' => 'AA',
            'quantity' => 800,
            'unit_price' => 5.10,
            'total_amount' => 4080,
            'currency' => 'USD',
            'status' => 'pending',
        ]);
        Offer::query()->create([
            'offer_number' => 'OFF-DASH-OPEN',
            'user_id' => $otherUser->id,
            'crop_type' => 'Robusta',
            'quantity' => 500,
            'unit_price' => 4.00,
            'total_amount' => 2000,
            'currency' => 'USD',
            'status' => 'open',
        ]);

        $this->actingAs($buyer)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboards/Buyer')
                ->has('recommendedOffers', 2)
                ->where('recommendedOffers.0.id', $otherPendingOffer->id)
                ->where('recommendedOffers.0.submitted_by', $otherUser->name)
                ->where('recommendedOffers.0.origin', 'Mbale, Eastern')
                ->where('recommendedOffers.1.id', $ownPendingOffer->id)
                ->where('recommendedOffers.1.submitted_by', 'You')
                ->where('recommendedOffers.1.price', 'USD 4.25/kg')
                ->where('recommendedOffers.1.delivery', 'FOB Mombasa'));

        $this->assertSame('/offers/'.$ownPendingOffer->id, route('offers.show', $ownPendingOffer, false));
        $this->withoutMiddleware(\App\Http\Middleware\EnsureProfileIsComplete::class)
            ->actingAs($buyer)
            ->get(route('offers.show', $ownPendingOffer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exchange/OfferProfile')
                ->where('offer.id', $ownPendingOffer->id)
                ->where('offer.reference', 'OFF-DASH-OWN')
                ->where('offer.cropType', 'Robusta')
                ->where('offer.quantityKg', 1200));

        $this->get(route('offers.show', $otherPendingOffer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('offer.id', $otherPendingOffer->id)
                ->where('offer.market.title', 'Bugisu Arabica lot')
                ->where('offer.market.origin', 'Mbale, Eastern'));
    }

    private function createDashboardLot(User $user, ?int $inventoryId, string $status): Lot
    {
        return Lot::query()->create([
            'user_id' => $user->id,
            'inventory_id' => $inventoryId,
            'lot_number' => 'LOT-DASH-'.strtoupper(Str::random(8)),
            'lot_name' => 'Dashboard coffee lot',
            'grade' => 'AA',
            'process' => 'Washed',
            'origin' => 'Uganda',
            'region' => 'Central',
            'net_weight_kg' => 1200,
            'quantity_bags' => 20,
            'bag_weight_kg' => 60,
            'status' => $status,
        ]);
    }
}
