<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Lot;
use App\Models\Offer;
use App\Models\User;
use App\Services\CoffeeDiscoveryService;
use App\Services\CoffeeRequirementExtractor;
use App\Tools\SearchCoffeeListings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class CoffeeDiscoveryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_returns_fifteen_ranked_results_for_the_marketplace_more_results_link(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $listings = [];
        for ($index = 0; $index < 15; $index++) {
            $listings[] = $this->createListing($seller, 'Robusta');
        }

        $results = app(CoffeeDiscoveryService::class)->search(['coffee_type' => 'Robusta'], $buyer->id);

        $this->assertCount(15, $results);
        $this->assertSame(100, $results[0]['match_score']);
        $this->assertSame(array_reverse(array_map(static fn (Market $market): int => $market->id, $listings)), array_column($results, 'listing_id'));
    }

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

    public function test_discovery_excludes_ineligible_rows_but_shows_owners_their_public_listing_without_buy_actions(): void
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
        $ownLot = Lot::query()->create([
            'user_id' => $buyer->id,
            'lot_number' => 'DISCOVERY-'.strtoupper(str()->random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 100,
            'bag_weight_kg' => 50,
            'net_weight_kg' => 5000,
            'status' => 'listing_ready',
        ]);
        $ownListing = Market::query()->create(array_replace($base, [
            'lot_id' => $ownLot->id,
            'user_id' => $buyer->id,
            'title' => 'My own listing',
        ]));

        $results = app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Arabica',
            'origin_country' => 'Uganda',
        ], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame($ownListing->id, $results[0]['listing_id']);
        $this->assertTrue($results[0]['is_own_listing']);
        $this->assertFalse($results[0]['can_buy']);
        $this->assertFalse($results[0]['can_request_sample']);
    }

    public function test_discovery_excludes_explicit_demo_rows_and_uses_configured_url_origin(): void
    {
        $seller = User::factory()->create(['first_name' => 'Uganda', 'last_name' => 'Seller']);
        $buyer = User::factory()->create();
        $demoListing = $this->createListing($seller, 'Robusta', ['metadata' => ['demo_data' => true]]);
        $genuineListing = $this->createListing($seller, 'Robusta');

        config(['app.url' => 'https://trade.beanorigin.example']);
        URL::forceRootUrl('http://127.0.0.1:8000');

        try {
            $results = app(CoffeeDiscoveryService::class)->search(['coffee_type' => 'Robusta'], $buyer->id);
        } finally {
            URL::forceRootUrl(null);
        }

        $this->assertCount(1, $results);
        $resultIds = array_column($results, 'listing_id');
        $this->assertContains($genuineListing->id, $resultIds);
        $this->assertNotContains($demoListing->id, $resultIds);
        $this->assertSame('https://trade.beanorigin.example/market/'.$genuineListing->id, $results[0]['listing_url']);
    }

    public function test_tool_reports_no_verified_result_when_only_explicit_demo_rows_match(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->createListing($seller, 'Robusta', ['metadata' => ['demo_data' => true]]);
        $tool = new SearchCoffeeListings(
            app(CoffeeDiscoveryService::class),
            app(CoffeeRequirementExtractor::class),
            $buyer->id,
        );

        $result = json_decode($tool->handle(new Request(['coffee_type' => 'Robusta'])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, $result['count']);
        $this->assertSame([], $result['results']);
        $this->assertStringContainsString('No eligible public listing record', $result['message']);
    }

    public function test_search_tool_handles_free_text_with_structured_requirements(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->createListing($seller, 'Robusta');
        $tool = new SearchCoffeeListings(
            app(CoffeeDiscoveryService::class),
            app(CoffeeRequirementExtractor::class),
            $buyer->id,
        );

        $result = json_decode($tool->handle(new Request([
            'query' => 'Uganda Robusta lot',
            'coffee_type' => 'Robusta',
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $result['count']);
        $this->assertSame($listing->id, $result['results'][0]['listing_id']);
        $this->assertSame('exact', $result['results'][0]['match']);
        $this->assertSame([], $result['results'][0]['unmet_requirements']);
    }

    public function test_robusta_grade_search_ranks_exact_match_then_closest_grade_alternatives(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $robustaAa = $this->createListing($seller, 'Robusta', ['metadata' => ['grade' => 'AA']]);
        $robustaAb = $this->createListing($seller, 'Robusta', ['metadata' => ['grade' => 'AB']]);
        $robustaFaq = $this->createListing($seller, 'Robusta', ['metadata' => ['grade' => 'FAQ']]);
        $arabicaAa = $this->createListing($seller, 'Arabica', ['metadata' => ['grade' => 'AA']]);

        $criteria = app(CoffeeRequirementExtractor::class)->normalize([
            'query' => 'Find me Robusta AA grade',
        ]);
        $results = app(CoffeeDiscoveryService::class)->search($criteria, $buyer->id);

        $this->assertSame(
            [$robustaAa->id, $robustaAb->id, $robustaFaq->id, $arabicaAa->id],
            array_column($results, 'listing_id'),
        );
        $this->assertSame(['exact', 'alternative', 'alternative', 'alternative'], array_column($results, 'match'));
        $this->assertSame(100, $results[0]['match_score']);
        $this->assertGreaterThan($results[2]['match_score'], $results[1]['match_score']);
        $this->assertTrue($results[0]['can_buy']);
        $this->assertFalse($results[1]['can_buy']);
        $this->assertContains(['label' => 'Coffee type', 'actual' => 'Robusta'], $results[1]['matched_requirements']);
        $this->assertStringContainsString('Grade: requested AA, recorded AB', $results[1]['unmet_requirements'][0]);
    }

    public function test_missing_grade_is_reported_and_alternatives_stay_unbuyable(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $listing = $this->createListing($seller, 'Robusta', ['metadata' => ['grade' => '']]);

        $results = app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'grade' => 'AA',
        ], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame($listing->id, $results[0]['listing_id']);
        $this->assertSame('alternative', $results[0]['match']);
        $this->assertFalse($results[0]['can_buy']);
        $this->assertStringContainsString('recorded not specified', $results[0]['unmet_requirements'][0]);
    }

    public function test_origin_processing_price_and_quantity_contribute_to_relevance_score(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $exact = $this->createListing($seller, 'Robusta', [
            'metadata' => ['grade' => 'AA', 'origin' => 'Uganda', 'process' => 'Natural'],
        ]);
        $nearby = $this->createListing($seller, 'Robusta', [
            'available_quantity' => 1000,
            'price_per_unit' => 7.5,
            'metadata' => ['grade' => 'AA', 'origin' => 'Uganda', 'process' => 'Natural'],
        ]);
        $lessRelevant = $this->createListing($seller, 'Robusta', [
            'price_per_unit' => 9,
            'metadata' => ['grade' => 'AA', 'origin' => 'Kenya', 'process' => 'Washed'],
        ]);

        $results = app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'grade' => 'AA',
            'origin_country' => 'Uganda',
            'processing_method' => 'Natural',
            'minimum_quantity' => 2000,
            'quantity_unit' => 'kg',
            'maximum_price' => 8,
            'currency' => 'USD',
            'price_unit' => 'kg',
        ], $buyer->id);

        $this->assertSame([$exact->id, $nearby->id, $lessRelevant->id], array_column($results, 'listing_id'));
        $this->assertSame('exact', $results[0]['match']);
        $this->assertSame('alternative', $results[1]['match']);
        $this->assertGreaterThan($results[2]['match_score'], $results[1]['match_score']);
        $this->assertFalse($results[1]['can_buy']);
        $this->assertSame(50, collect($results[1]['requirements'])->firstWhere('key', 'minimum_quantity')['relevance_score']);
    }

    public function test_listing_price_is_separate_and_empty_offer_results_do_not_invent_offers(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->createListing($seller, 'Robusta', ['price_per_unit' => 8.25, 'minimum_order_quantity' => 25]);

        $results = app(CoffeeDiscoveryService::class)->search(['coffee_type' => 'Robusta'], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame($listing->id, $results[0]['listing_id']);
        $this->assertSame('8.25', $results[0]['listing_price']);
        $this->assertSame('25.00', $results[0]['minimum_order_quantity']);
        $this->assertSame([], $results[0]['offers']);
    }

    public function test_every_requested_product_requirement_must_match_for_an_exact_buyable_result(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->createListing($seller, 'Robusta', ['metadata' => [
            'type' => 'Robusta', 'origin' => 'Uganda', 'process' => 'Natural',
        ]]);

        $results = app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Colombia',
            'processing_method' => 'Natural',
        ], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame('alternative', $results[0]['match']);
        $this->assertFalse($results[0]['can_buy']);
        $this->assertSame(['Origin: requested Colombia, recorded Uganda'], $results[0]['unmet_requirements']);
    }

    public function test_budget_match_never_uses_an_offer_price_as_the_listing_asking_price(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->createListing($seller, 'Robusta', ['price_per_unit' => 8.25, 'currency' => 'USD']);
        Offer::query()->create([
            'offer_number' => 'DISC-EUR-'.strtoupper(str()->random(5)),
            'user_id' => null,
            'market_id' => $listing->id,
            'crop_type' => 'Robusta',
            'quantity' => 100,
            'unit_price' => 4.25,
            'total_amount' => 425,
            'currency' => 'EUR',
            'status' => 'open',
        ]);

        $results = app(CoffeeDiscoveryService::class)->search([
            'coffee_type' => 'Robusta',
            'maximum_price' => 5,
            'currency' => 'USD',
        ], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertSame('alternative', $results[0]['match']);
        $this->assertFalse($results[0]['can_buy']);
        $this->assertSame('8.25', $results[0]['listing_price']);
        $this->assertSame('USD', $results[0]['listing_currency']);
        $this->assertStringContainsString('Budget: requested USD 5', $results[0]['unmet_requirements'][0]);
        $this->assertSame('EUR', $results[0]['offers'][0]['currency']);
    }

    public function test_discovery_keeps_missing_optional_fields_empty_and_links_only_real_offer_data(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $listing = $this->createListing($seller, 'Robusta');
        $listing->update(['metadata' => ['type' => 'Robusta']]);
        $offer = Offer::query()->create([
            'offer_number' => 'DISC-OFFER-'.strtoupper(str()->random(5)),
            'user_id' => null,
            'market_id' => $listing->id,
            'crop_type' => 'Robusta',
            'quantity' => 100,
            'unit_price' => 6.25,
            'total_amount' => 625,
            'currency' => 'USD',
            'status' => 'open',
        ]);

        $results = app(CoffeeDiscoveryService::class)->search(['coffee_type' => 'Robusta'], $buyer->id);

        $this->assertCount(1, $results);
        $this->assertNull($results[0]['farm']);
        $this->assertNull($results[0]['screen_size']);
        $this->assertNull($results[0]['delivery_destination']);
        $this->assertTrue($results[0]['can_buy']);
        $this->assertTrue($results[0]['can_request_sample']);
        $this->assertSame('7.50', $results[0]['listing_price']);
        $this->assertSame(1, count($results[0]['offers']));
        $this->assertSame($offer->id, $results[0]['offers'][0]['id']);
        $this->assertSame(6.25, $results[0]['offers'][0]['unit_price']);
        $this->assertTrue($results[0]['offers'][0]['can_express_interest']);
    }

    public function test_selected_comparison_listings_are_rechecked_and_ineligible_rows_are_removed(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $eligible = $this->createListing($seller, 'Robusta');
        $becameUnavailable = $this->createListing($seller, 'Robusta');
        $becameUnavailable->update(['status' => 'sold']);

        $results = app(CoffeeDiscoveryService::class)->searchByListingIds(
            [$eligible->id, $becameUnavailable->id],
            $buyer->id,
            ['coffee_type' => 'Robusta', 'origin_country' => 'Uganda'],
        );

        $this->assertCount(1, $results);
        $this->assertSame($eligible->id, $results[0]['listing_id']);
        $this->assertSame('exact', $results[0]['match']);
        $this->assertTrue($results[0]['can_buy']);
    }

    public function test_comparison_can_resolve_public_listing_references_without_a_saved_snapshot(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer', 'trade_role' => 'buyer']);
        $first = $this->createListing($seller, 'Robusta');
        $second = $this->createListing($seller, 'Robusta');

        $results = app(CoffeeDiscoveryService::class)->searchByListingReferences([
            $first->lot->lot_number,
            $second->lot->lot_number,
        ], $buyer->id, ['coffee_type' => 'Robusta']);

        $this->assertCount(2, $results);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            array_column($results, 'listing_id'),
        );
        $this->assertSame(['exact'], array_values(array_unique(array_column($results, 'match'))));
    }

    public function test_seller_search_results_do_not_expose_buyer_only_actions(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $otherSeller = User::factory()->create(['role' => 'seller', 'trade_role' => 'seller']);
        $listing = $this->createListing($seller, 'Robusta');
        Offer::query()->create([
            'offer_number' => 'SELLER-DISC-'.strtoupper(str()->random(5)),
            'user_id' => null,
            'market_id' => $listing->id,
            'crop_type' => 'Robusta',
            'quantity' => 100,
            'unit_price' => 6.25,
            'total_amount' => 625,
            'currency' => 'USD',
            'status' => 'open',
        ]);

        $results = app(CoffeeDiscoveryService::class)->search(['coffee_type' => 'Robusta'], $otherSeller->id);

        $this->assertCount(1, $results);
        $this->assertFalse($results[0]['can_buy']);
        $this->assertFalse($results[0]['can_request_sample']);
        $this->assertFalse($results[0]['offers'][0]['can_express_interest']);
    }

    /** @param array<string, mixed> $marketOverrides */
    private function createListing(User $seller, string $coffeeType, array $marketOverrides = []): Market
    {
        $lot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'DISCOVERY-'.strtoupper(str()->random(8)),
            'process' => 'Natural',
            'grade' => 'AA',
            'variety' => $coffeeType,
            'origin' => 'Uganda',
            'region' => 'Bugisu',
            'quantity_bags' => 100,
            'bag_weight_kg' => 50,
            'net_weight_kg' => 5000,
            'status' => 'listing_ready',
        ]);
        $metadata = array_replace([
            'type' => $coffeeType,
            'origin' => 'Uganda',
            'region' => 'Bugisu',
            'process' => 'Natural',
        ], $marketOverrides['metadata'] ?? []);
        unset($marketOverrides['metadata']);

        return Market::query()->create(array_replace([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Uganda '.$coffeeType.' lot',
            'quantity' => 5000,
            'available_quantity' => 5000,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 7.5,
            'status' => 'live',
            'is_public' => true,
            'metadata' => $metadata,
        ], $marketOverrides));
    }

}
