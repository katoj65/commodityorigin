<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Lot;
use App\Models\User;
use App\Http\Middleware\EnsureProfileIsComplete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExchangePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_the_exchange_uses_unique_available_public_listings_for_listing_ready_lots(): void
    {
        $buyer = User::factory()->create();
        $lot = $this->createLot(['lot_number' => 'LOT-KAP-01']);
        $listing = $this->createListing($lot, [
            'title' => 'Kapchorwa AA Washed',
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Washed', 'quality_score' => 88],
            'quantity' => 500,
            'available_quantity' => 120,
            'unit' => 'mt',
            'currency' => 'UGX',
            'price_per_unit' => 12.5,
            'created_at' => '2026-01-01 10:00:00',
        ]);

        // A second live listing for this same physical lot must not duplicate
        // it in the exchange; the newest eligible market record is canonical.
        $newestListing = $this->createListing($lot, [
            'title' => 'Kapchorwa AA Washed · Updated',
            'quantity' => 500,
            'available_quantity' => 90,
            'unit' => 'mt',
            'currency' => 'UGX',
            'price_per_unit' => 13.0,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Washed', 'quality_score' => 88],
            'created_at' => '2026-01-02 10:00:00',
        ]);
        $differentMarketUser = User::factory()->create(['role' => 'exporter']);
        $this->createListing($lot, [
            'user_id' => $differentMarketUser->id,
            'title' => 'Newer listing with a different lot owner',
            'created_at' => '2026-01-04 10:00:00',
        ]);

        // A separate eligible physical lot must also be displayed. The
        // Exchange must not collapse valid listings across different lots.
        $secondLot = $this->createLot(['lot_number' => 'LOT-KASESE-02']);
        $secondListing = $this->createListing($secondLot, [
            'title' => 'Kasese AA Natural',
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Natural'],
            'quantity' => 240,
            'available_quantity' => 180,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 5.75,
            'created_at' => '2026-01-03 10:00:00',
        ]);

        $privateLot = $this->createLot(['lot_number' => 'LOT-PRIVATE']);
        $this->createListing($privateLot, ['is_public' => false]);
        $noStockLot = $this->createLot(['lot_number' => 'LOT-EMPTY']);
        $this->createListing($noStockLot, ['available_quantity' => 0, 'quantity' => 500]);
        $reservedLot = $this->createLot(['lot_number' => 'LOT-RESERVED']);
        $this->createListing($reservedLot, ['available_quantity' => null, 'quantity' => 20, 'reserved_quantity' => 20]);
        $notReadyLot = $this->createLot(['lot_number' => 'LOT-NOT-READY', 'status' => 'ready']);
        $this->createListing($notReadyLot, ['title' => 'Lot is not listing ready']);
        $this->createListing(null, ['title' => 'Generic listing without a physical lot']);
        $this->createListing($this->createLot(['lot_number' => 'LOT-INACTIVE']), ['status' => 'withdrawn']);

        $response = $this->actingAs($buyer)->get(route('exchange.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Exchange/Index')
            ->has('lots.data', 2)
            ->where('lots.data.0.id', $secondListing->id)
            ->where('lots.data.0.lot_code', $secondLot->lot_number)
            ->where('lots.data.0.name', 'Kasese AA Natural')
            ->where('lots.data.0.type', 'Arabica')
            ->where('lots.data.0.origin', 'Uganda')
            ->where('lots.data.0.grade', $secondLot->grade)
            ->where('lots.data.0.process', 'Natural')
            ->where('lots.data.0.quantity', 180)
            ->where('lots.data.0.unit', 'kg')
            ->where('lots.data.0.price_per_unit', 5.75)
            ->where('lots.data.0.currency', 'USD')
            ->where('lots.data.0.status', 'live')
            ->where('lots.data.1.id', $newestListing->id)
            ->where('lots.data.1.lot_code', $lot->lot_number)
            ->where('lots.data.1.name', 'Kapchorwa AA Washed · Updated')
            ->where('lots.data.1.quantity', 90)
        );

        $this->assertNotSame((int) $listing->id, (int) $newestListing->id);
        $this->assertNotSame((int) $newestListing->lot_id, (int) $secondListing->lot_id);
        $this->actingAs($buyer)->get(route('market.show', $newestListing->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Market/ProductProfile')
                ->where('item.id', $newestListing->id)
                ->where('item.lot_id', $lot->id));
    }

    private function createLot(array $overrides = []): Lot
    {
        $owner = User::factory()->create(['role' => 'exporter']);

        return Lot::query()->create(array_merge([
            'user_id' => $owner->id,
            'lot_number' => 'LOT-'.strtoupper(\Illuminate\Support\Str::random(8)),
            'process' => 'Natural',
            'grade' => 'AA',
            'quantity_bags' => 20,
            'bag_weight_kg' => 60,
            'status' => 'listing_ready',
            'net_weight_kg' => 1200,
            'origin' => 'Uganda',
            'region' => 'Kapchorwa',
        ], $overrides));
    }

    private function createListing(?Lot $lot, array $overrides = []): Market
    {
        return Market::query()->create(array_merge([
            'lot_id' => $lot?->id,
            'user_id' => $lot?->user_id,
            'title' => 'Coffee listing',
            'description' => null,
            'quantity' => 100,
            'available_quantity' => 100,
            'reserved_quantity' => null,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.5,
            'pricing_type' => 'fixed',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta', 'origin' => 'Uganda', 'process' => 'Natural'],
        ], $overrides));
    }
}
