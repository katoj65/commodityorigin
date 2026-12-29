<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Lot;
use App\Models\Offer;
use App\Models\User;
use App\Services\CoffeeDiscoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoffeeDiscoveryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_joins_public_eligible_market_listing_to_unclaimed_open_seller_offer(): void
    {
        $seller = User::factory()->create(['first_name' => 'Uganda', 'last_name' => 'Seller']);
        $buyer = User::factory()->create();
        $lot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'DISCOVERY-'.strtoupper(str()->random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 50,
            'net_weight_kg' => 5000,
            'status' => 'listing_ready',
        ]);
        $market = Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Uganda Arabica Washed',
            'quantity' => 5000,
            'available_quantity' => 3000,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 8,
            'incoterm' => 'FOB Mombasa',
            'delivery_location' => 'Dubai',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'region' => 'Bugisu', 'process' => 'Washed'],
        ]);
        Offer::query()->create([
            'offer_number' => 'OFF-OPEN-'.str()->random(8),
            'market_id' => $market->id,
            'user_id' => null,
            'crop_type' => 'Arabica',
            'quantity' => 2000,
            'unit_price' => 7.5,
            'total_amount' => 15000,
            'currency' => 'USD',
            'incoterm' => 'CIF Dubai',
            'status' => 'open',
        ]);
        Offer::query()->create([
            'offer_number' => 'OFF-PRIVATE-'.str()->random(8),
            'market_id' => $market->id,
            'user_id' => $buyer->id,
            'crop_type' => 'Arabica',
            'quantity' => 1000,
            'unit_price' => 7,
            'total_amount' => 7000,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $results = app(CoffeeDiscoveryService::class)->search([
            'query' => 'CIF Dubai',
            'coffee_type' => 'Arabica',
            'origin_country' => 'Uganda',
            'region' => 'Bugisu',
            'processing_method' => 'Washed',
            'minimum_quantity' => 2000,
        ], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame('exact', $results[0]['match']);
        $this->assertSame('Uganda Seller', $results[0]['seller']);
        $this->assertSame(3000.0, $results[0]['available_quantity']);
        $this->assertCount(1, $results[0]['offers']);
        $this->assertSame('open', $results[0]['offers'][0]['status']);
        $this->assertSame('CIF Dubai', $results[0]['offers'][0]['incoterm']);
    }

    public function test_discovery_excludes_private_non_live_empty_expired_and_own_listings(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $lot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'DISCOVERY-'.strtoupper(str()->random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 50,
            'net_weight_kg' => 5000,
            'status' => 'listing_ready',
        ]);
        $base = [
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'quantity' => 1000,
            'available_quantity' => 1000,
            'price_per_unit' => 5,
            'unit' => 'kg',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda'],
        ];

        Market::query()->create(array_replace($base, ['title' => 'Private', 'is_public' => false]));
        Market::query()->create(array_replace($base, ['title' => 'Not live', 'status' => 'draft']));
        Market::query()->create(array_replace($base, ['title' => 'No stock', 'available_quantity' => 0]));
        Market::query()->create(array_replace($base, ['title' => 'Expired', 'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'offer_expires_at' => now()->subDay()->toDateString()]]));
        Market::query()->create(array_replace($base, ['user_id' => $buyer->id, 'title' => 'Own listing']));

        $this->assertSame([], app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Arabica',
            'origin_country' => 'Uganda',
        ], $buyer->id));
    }
}
