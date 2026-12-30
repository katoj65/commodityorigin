<?php

namespace Tests\Feature;

use App\Models\Lot;
use App\Models\Market;
use App\Models\User;
use App\Models\CartItem;
use App\Services\CheckoutService;
use App\Services\LotService;
use App\Services\MarketService;
use App\Http\Middleware\EnsureProfileIsComplete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketplaceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_public_discovery_excludes_owner_mismatches_draft_lots_and_zero_stock(): void
    {
        $owner = User::factory()->create(['role' => 'exporter']);
        $otherSeller = User::factory()->create(['role' => 'exporter']);
        $readyLot = $this->lot($owner, 'listing_ready');
        $draftLot = $this->lot($owner, 'draft');

        $eligible = $this->listing($readyLot, $owner);
        $this->listing($readyLot, $otherSeller);
        $this->listing($draftLot, $owner);
        $this->listing($readyLot, $owner, ['available_quantity' => 0]);

        $discoverableIds = app(MarketService::class)->liveMarkets()->modelKeys();

        $this->assertSame([$eligible->id], $discoverableIds);
    }

    public function test_buyer_cannot_open_a_live_listing_that_is_not_discoverable(): void
    {
        $seller = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create();
        $listing = $this->listing($this->lot($seller, 'draft'), $seller);

        $this->actingAs($buyer)->get(route('market.show', $listing))->assertNotFound();
        $this->actingAs($buyer)->post(route('market.buy', $listing), ['quantity' => 1])->assertNotFound();
    }

    public function test_lot_publishing_rejects_another_users_lot_and_zero_available_stock(): void
    {
        $owner = User::factory()->create(['role' => 'exporter']);
        $otherSeller = User::factory()->create(['role' => 'exporter']);
        $lot = $this->lot($owner, 'draft');
        $service = app(LotService::class);

        try {
            $service->publish($lot, $otherSeller, $this->publishData());
            $this->fail('A seller must not publish another user’s lot.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('markets', 0);
        }

        $zeroStock = $this->publishData(['available_quantity' => 0]);
        try {
            $service->publish($lot, $owner, $zeroStock);
            $this->fail('A public live listing must start with available stock.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('markets', 0);
            $this->assertSame('draft', $lot->fresh()->status);
        }
    }

    public function test_listing_updates_reject_an_owner_mismatched_lot(): void
    {
        $owner = User::factory()->create(['role' => 'exporter']);
        $seller = User::factory()->create(['role' => 'exporter']);
        $listing = $this->listing($this->lot($owner, 'listing_ready'), $seller);

        $this->actingAs($seller)->patch(route('market.update', $listing), [
            'name' => $listing->title,
            'price_per_kg' => '5.00',
            'quantity' => '100.00',
        ])->assertSessionHasErrors('lot');

        $this->assertSame($seller->id, $listing->fresh()->user_id);
        $this->assertSame($owner->id, $listing->fresh()->lot->user_id);
    }

    public function test_reservation_exhaustion_hides_listing_and_release_restores_discoverability(): void
    {
        $seller = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create();
        $listing = $this->listing($this->lot($seller, 'listing_ready'), $seller);
        $this->cartItem($buyer, $listing, 100);

        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) \Illuminate\Support\Str::uuid());
        $order = $payment->orders->first();

        $this->assertSame('0.00', $listing->fresh()->available_quantity);
        $this->assertNotContains($listing->id, app(MarketService::class)->liveMarkets()->modelKeys());

        app(CheckoutService::class)->cancelCoffeeOrder($order);

        $this->assertSame('100.00', $listing->fresh()->available_quantity);
        $this->assertContains($listing->id, app(MarketService::class)->liveMarkets()->modelKeys());
    }

    public function test_competing_buyer_request_cannot_reserve_stock_after_another_reservation(): void
    {
        $seller = User::factory()->create(['role' => 'exporter']);
        $firstBuyer = User::factory()->create();
        $secondBuyer = User::factory()->create();
        $listing = $this->listing($this->lot($seller, 'listing_ready'), $seller, [
            'quantity' => 100,
            'available_quantity' => 100,
        ]);
        $this->cartItem($firstBuyer, $listing, 60);
        $this->cartItem($secondBuyer, $listing, 60);
        $checkout = app(CheckoutService::class);

        $checkout->placeDemoCoffeePayment($firstBuyer, (string) \Illuminate\Support\Str::uuid());

        try {
            $checkout->placeDemoCoffeePayment($secondBuyer, (string) \Illuminate\Support\Str::uuid());
            $this->fail('A second buyer must not reserve stock already committed by the first buyer.');
        } catch (ValidationException) {
            $this->assertSame('40.00', $listing->fresh()->available_quantity);
            $this->assertSame('60.00', $listing->fresh()->reserved_quantity);
            $this->assertDatabaseCount('orders', 1);
        }
    }

    private function lot(User $owner, string $status): Lot
    {
        return Lot::query()->create([
            'user_id' => $owner->id,
            'lot_number' => 'INTEGRITY-'.strtoupper(\Illuminate\Support\Str::random(8)),
            'process' => 'Natural',
            'grade' => 'AA',
            'variety' => 'Robusta',
            'quantity_bags' => 10,
            'bag_weight_kg' => 10,
            'net_weight_kg' => 100,
            'status' => $status,
        ]);
    }

    private function listing(Lot $lot, User $seller, array $overrides = []): Market
    {
        return Market::query()->create(array_merge([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Integrity test coffee',
            'quantity' => 100,
            'available_quantity' => 100,
            'reserved_quantity' => 0,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 5,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta'],
        ], $overrides));
    }

    private function publishData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Integrity test coffee',
            'quantity' => 100,
            'price_per_unit' => 5,
        ], $overrides);
    }

    private function cartItem(User $buyer, Market $listing, float $quantity): CartItem
    {
        return CartItem::query()->create([
            'user_id' => $buyer->id,
            'cartable_id' => $listing->id,
            'cartable_type' => Market::class,
            'physical_lot_id' => $listing->lot_id,
            'quantity' => $quantity,
            'unit_price' => $listing->price_per_unit,
            'status' => CartItem::STATUS_ACTIVE,
            'listing_snapshot' => ['seller_id' => $listing->user_id],
            'unit' => 'kg',
            'currency' => 'USD',
        ]);
    }
}
