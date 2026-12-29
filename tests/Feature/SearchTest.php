<?php

namespace Tests\Feature;

use App\Models\Lot;
use App\Models\Market;
use App\Models\User;
use App\Http\Middleware\EnsureProfileIsComplete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_searching_by_keyword_matches_the_listings_real_title(): void
    {
        $user = User::factory()->create();
        $this->listing($user, [
            'title' => 'Yirgacheffe Reserve',
            'price_per_unit' => 6.5,
        ]);
        $this->listing($user, [
            'title' => 'Bugisu AA',
            'price_per_unit' => 4,
        ]);

        $response = $this->actingAs($user)->get(route('search.index', ['q' => 'Yirgacheffe']));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.name', 'Yirgacheffe Reserve')
            ->where('results.0.price_per_kg', 6.5)
        );
    }

    public function test_searching_matches_metadata_backed_origin_type_and_process(): void
    {
        $user = User::factory()->create();
        $this->listing($user, [
            'title' => 'Reserve Lot',
            'price_per_unit' => 6.5,
            'metadata' => ['origin' => 'Ethiopia', 'type' => 'Arabica', 'process' => 'Washed'],
        ]);

        $this->actingAs($user)->get(route('search.index', ['q' => 'Ethiopia']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results', 1));

        $this->actingAs($user)->get(route('search.index', ['q' => 'Washed']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results', 1));
    }

    public function test_searching_matches_a_lot_backed_listings_lot_number(): void
    {
        $user = User::factory()->create();
        $lot = Lot::query()->create([
            'user_id' => $user->id,
            'lot_number' => 'LOT-SEARCH-01',
            'process' => 'Washed',
            'grade' => 'A1',
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 600,
            'status' => 'listing_ready',
        ]);
        Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $user->id,
            'title' => 'Some Listing',
            'quantity' => 100,
            'price_per_unit' => 6.5,
            'status' => 'live',
        ]);

        $this->actingAs($user)->get(route('search.index', ['q' => 'LOT-SEARCH-01']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('results', 1)
                ->where('results.0.lot_code', 'LOT-SEARCH-01')
            );
    }

    public function test_price_and_type_filters_use_the_real_columns(): void
    {
        $user = User::factory()->create();
        $this->listing($user, [
            'title' => 'Cheap Robusta',
            'price_per_unit' => 2,
            'metadata' => ['type' => 'Robusta'],
        ]);
        $this->listing($user, [
            'title' => 'Pricey Arabica',
            'price_per_unit' => 20,
            'metadata' => ['type' => 'Arabica'],
        ]);

        $this->actingAs($user)->get(route('search.index', ['q' => 'coffee', 'min_price' => 10]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results', 0));

        $this->actingAs($user)->get(route('search.index', ['q' => 'Arabica', 'type' => 'Arabica']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('results', 1)
                ->where('results.0.name', 'Pricey Arabica')
            );
    }

    public function test_suggest_endpoint_returns_the_real_title_and_price(): void
    {
        $user = User::factory()->create();
        $this->listing($user, [
            'title' => 'Suggest Me',
            'price_per_unit' => 9.25,
        ]);

        $response = $this->actingAs($user)->getJson(route('search.suggest', ['q' => 'Suggest']));

        $response->assertOk();
        $response->assertJson([
            'results' => [
                ['name' => 'Suggest Me', 'price_per_kg' => 9.25],
            ],
        ]);
    }

    public function test_an_empty_keyword_returns_no_results_and_does_not_log(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('search.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results', 0));

        $this->assertDatabaseCount('search_logs', 0);
    }

    private function listing(User $seller, array $overrides): Market
    {
        $lot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'SEARCH-'.strtoupper(\Illuminate\Support\Str::random(8)),
            'process' => 'Washed',
            'grade' => 'AA',
            'variety' => 'Arabica',
            'quantity_bags' => 10,
            'bag_weight_kg' => 10,
            'net_weight_kg' => 100,
            'status' => 'listing_ready',
        ]);

        return Market::query()->create(array_merge([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'quantity' => 100,
            'available_quantity' => 100,
            'price_per_unit' => 6,
            'status' => 'live',
            'is_public' => true,
        ], $overrides));
    }
}
