<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmCollection;
use App\Models\Lot;
use App\Models\Market;
use App\Models\Currency;
use App\Models\ProcessingMetadata;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchCreateLotTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_creator_can_view_the_batch_lot_creation_page(): void
    {
        $context = $this->makeBatchCreationContext();

        $this->actingAs($context['user'])
            ->get(route('batch.create-lot', $context['batch']))
            ->assertOk();
    }

    public function test_non_creator_cannot_view_the_batch_lot_creation_page(): void
    {
        $context = $this->makeBatchCreationContext();
        $otherUser = $this->userWithProfile([
            'role' => 'processor',
        ]);

        $this->actingAs($otherUser)
            ->get(route('batch.create-lot', $context['batch']))
            ->assertForbidden();
    }

    public function test_batch_creator_can_store_a_lot_from_the_batch(): void
    {
        $context = $this->makeBatchCreationContext();

        $response = $this->actingAs($context['user'])
            ->post(route('batch.store-lot', $context['batch']), [
                'lot_number' => 'LOT-BATCH-2026-01',
                'lot_name' => 'Sidama Bensa - Special Selection',
                'allocation_kg' => 400,
                'quantity_bags' => 10,
                'bag_weight_kg' => 60,
                'grade' => 'A1',
                'process' => 'Washed',
                'warehouse' => 'Addis Ababa Central',
                'packaging_type' => 'GrainPro',
                'screen_size' => '17/18',
                'altitude' => '1,950 - 2,100',
                'aroma_score' => 8.75,
                'acidity_score' => 9.00,
                'body_score' => 8.25,
                'target_market' => 'United Arab Emirates (Specialty)',
                'price' => 12.50,
                'tokenize' => true,
                'submission_intent' => 'create_and_tokenise',
            ]);

        $response->assertSessionHasNoErrors();
        $lot = Lot::query()->where('lot_number', 'LOT-BATCH-2026-01')->firstOrFail();
        $response->assertRedirect(route('lot.show', $lot));

        $this->assertDatabaseHas('lot_batch', [
            'lot_id' => $lot->id,
            'batch_id' => $context['batch']->id,
        ]);
        $this->assertSame($context['user']->id, $lot->user_id);
        $this->assertSame('400.00', (string) $lot->net_weight_kg);

        $this->assertDatabaseHas('lots', [
            'id' => $lot->id,
            'lot_name' => 'Sidama Bensa - Special Selection',
            'net_weight_kg' => 400,
            'packaging_type' => 'GrainPro',
            'price' => 12.50,
            'status' => 'tokenisation_ready',
        ]);
        $this->assertDatabaseCount('markets', 0);
    }

    public function test_new_lot_can_be_published_as_a_linked_offer_in_the_same_submission(): void
    {
        $context = $this->makeBatchCreationContext();
        Currency::query()->firstOrCreate(
            ['code' => 'USD'],
            ['name' => 'US Dollar', 'symbol' => '$', 'is_active' => true],
        );

        $this->actingAs($context['user'])->post(route('batch.store-lot', $context['batch']), [
            'lot_number' => 'LOT-BATCH-OFFER-01',
            'lot_name' => 'Traceable Uganda Arabica',
            'allocation_kg' => 400,
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'grade' => 'A1',
            'process' => 'Washed',
            'packaging_type' => 'GrainPro',
            'price' => 4.85,
            'publish_as_offer' => true,
            'offer_currency' => 'USD',
            'pricing_type' => 'negotiable',
            'offered_quantity' => 350,
            'minimum_order_quantity' => 50,
            'delivery_location' => 'Mombasa',
            'commercial_notes' => 'Buyer to confirm freight preference.',
            'submission_intent' => 'create_and_list',
        ])->assertSessionHasNoErrors();

        $lot = Lot::query()->where('lot_number', 'LOT-BATCH-OFFER-01')->firstOrFail();
        $offer = Market::query()->where('lot_id', $lot->id)->firstOrFail();
        $this->assertSame((int) $context['user']->id, (int) $offer->user_id);
        $this->assertSame('350.00', (string) $offer->quantity);
        $this->assertSame('350.00', (string) $offer->available_quantity);
        $this->assertSame('4.85', (string) $offer->price_per_unit);
        $this->assertSame('USD', $offer->currency);
        $this->assertSame('Mombasa', $offer->delivery_location);
        $this->assertSame('Buyer to confirm freight preference.', $offer->metadata['commercial_notes']);
        $this->assertSame('Ethiopia', $offer->metadata['origin']);
        $this->assertSame('Washed', $offer->metadata['process']);
        $this->assertSame('Heirloom Arabica', $offer->metadata['type']);
        $this->assertDatabaseCount('lots', 1);
        $this->assertDatabaseCount('markets', 1);
    }

    public function test_invalid_offer_quantity_rolls_back_the_new_lot(): void
    {
        $context = $this->makeBatchCreationContext();
        Currency::query()->firstOrCreate(
            ['code' => 'USD'],
            ['name' => 'US Dollar', 'symbol' => '$', 'is_active' => true],
        );

        $this->actingAs($context['user'])->post(route('batch.store-lot', $context['batch']), [
            'lot_number' => 'LOT-BATCH-OFFER-INVALID',
            'allocation_kg' => 400,
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'grade' => 'A1',
            'process' => 'Washed',
            'packaging_type' => 'GrainPro',
            'price' => 12.50,
            'publish_as_offer' => true,
            'offer_currency' => 'USD',
            'pricing_type' => 'fixed',
            'offered_quantity' => 450,
        ])->assertSessionHasErrors('offered_quantity');

        $this->assertDatabaseMissing('lots', ['lot_number' => 'LOT-BATCH-OFFER-INVALID']);
        $this->assertDatabaseCount('markets', 0);
    }

    public function test_offer_publication_requires_complete_commercial_terms_before_creating_the_lot(): void
    {
        $context = $this->makeBatchCreationContext();

        $this->actingAs($context['user'])->post(route('batch.store-lot', $context['batch']), [
            'lot_number' => 'LOT-BATCH-OFFER-MISSING-TERMS',
            'allocation_kg' => 400,
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'grade' => 'A1',
            'process' => 'Washed',
            'packaging_type' => 'GrainPro',
            'price' => 4.85,
            'publish_as_offer' => true,
            'submission_intent' => 'create_and_list',
        ])->assertSessionHasErrors(['offer_currency', 'pricing_type', 'offered_quantity']);

        $this->assertDatabaseCount('lots', 0);
        $this->assertDatabaseCount('markets', 0);
    }

    public function test_admin_can_create_a_lot_from_another_users_batch(): void
    {
        $context = $this->makeBatchCreationContext();
        $admin = $this->userWithProfile([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('batch.store-lot', $context['batch']), [
                'lot_number' => 'LOT-BATCH-2026-02',
                'lot_name' => 'Admin Managed Lot',
                'allocation_kg' => 250,
                'quantity_bags' => 5,
                'bag_weight_kg' => 50,
                'grade' => 'A1',
                'process' => 'Washed',
                'warehouse' => 'Kampala Export Hub',
                'packaging_type' => 'Vacuum',
                'screen_size' => '16/18',
                'altitude' => '1,950 - 2,100',
                'aroma_score' => 8.5,
                'acidity_score' => 8.8,
                'body_score' => 8.2,
                'target_market' => 'Japan Premium Roasters',
                'price' => 11.90,
                'tokenize' => false,
                'submission_intent' => 'create',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lot.show', Lot::query()->where('lot_number', 'LOT-BATCH-2026-02')->firstOrFail()));

        $this->assertDatabaseHas('lots', [
            'lot_number' => 'LOT-BATCH-2026-02',
            'user_id' => $admin->id,
            'status' => 'ready',
        ]);
        $lot = Lot::query()->where('lot_number', 'LOT-BATCH-2026-02')->firstOrFail();
        $this->assertDatabaseHas('lot_batch', [
            'lot_id' => $lot->id,
            'batch_id' => $context['batch']->id,
        ]);
    }

    /**
     * @return array{user: User, batch: Batch, farm: Farm, collection: FarmCollection}
     */
    private function makeBatchCreationContext(): array
    {
        $user = $this->userWithProfile([
            'role' => 'processor',
        ]);

        ProcessingMetadata::query()->firstOrCreate(
            ['slug' => 'washed'],
            ['name' => 'Washed', 'is_active' => true, 'sort_order' => 1],
        );

        $farmer = Farmer::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Samuel',
            'last_name' => 'Okello',
            'tel' => '+256700000001',
            'email' => 'samuel@example.com',
            'district' => 'Mbale',
            'subcounty' => 'Bungokho',
            'farmer_number' => 'FMR-TEST-'.uniqid(),
        ]);

        $farm = Farm::query()->create([
            'farmer_id' => $farmer->id,
            'name' => 'Sidama Bensa',
            'location' => 'Ethiopia',
            'country' => 'Ethiopia',
            'region' => 'Sidama',
            'size' => '6 acres',
            'altitude' => '1,950 - 2,100',
            'variety' => 'Heirloom Arabica',
            'latitude' => 1.2167,
            'longitude' => 34.4167,
        ]);

        $collection = FarmCollection::query()->create([
            'user_id' => $user->id,
            'farm_id' => $farm->id,
            'collection_code' => 'COL-LOT-TEST-01',
            'status' => 'processing',
            'collection_date' => '2026-04-20',
            'coffee_type' => 'Arabica',
            'variety' => 'Heirloom Arabica',
            'quantity' => 1000,
            'unit' => 'kg',
        ]);

        $batch = Batch::query()->create([
            'user_id' => $user->id,
            'batch_number' => 'BTC-2026-08',
            'variety' => 'Heirloom Arabica',
            'warehouse_location' => 'Addis Ababa Central',
            'quantity' => 20,
            'weight' => 1000,
            'price' => 12500,
            'moisture_content' => 11.2,
            'processing_date' => '2026-04-20',
            'processing_method' => 'Washed',
            'drying_method' => 'Raised Beds',
            'screen_size' => '17/18',
            'cup_score' => 87.2,
            'status' => 'received',
        ]);

        BatchFarmCollection::query()->create([
            'batch_id' => $batch->id,
            'farm_collection_id' => $collection->id,
            'farm_collection_code' => $collection->collection_code,
            'user_id' => $user->id,
            'status' => 'processing',
        ]);

        return compact('user', 'batch', 'farm', 'collection');
    }

    /** @param array<string, mixed> $attributes */
    private function userWithProfile(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
