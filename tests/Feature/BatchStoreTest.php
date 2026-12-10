<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_the_batch_index_page(): void
    {
        $user = $this->userWithProfile();

        Batch::query()->create([
            'user_id' => $user->id,
            'batch_number' => 'BATCH-2026-001',
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 12,
            'weight' => 720.5,
            'moisture_content' => 11.2,
            'status' => 'received',
            'notes' => 'Initial intake for quality review.',
        ]);

        $response = $this->actingAs($user)->get(route('batch.index'));

        $response->assertOk();
        $response->assertSee('BATCH-2026-001');
        $response->assertSee('Kampala Warehouse');
    }

    public function test_authenticated_users_can_store_a_batch(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Sipi Falls Farm']);
        $collection = FarmCollection::query()->create([
            'user_id' => $user->id,
            'farm_id' => $farm->id,
            'collection_code' => 'COL-2026-001',
            'status' => 'pending',
            'collection_date' => '2026-04-20',
            'coffee_type' => 'Arabica',
            'quantity' => 720.5,
            'unit' => 'kg',
        ]);

        $response = $this->actingAs($user)->post(route('batch.store'), [
            'batch_number' => 'BATCH-2026-001',
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity_bags' => 12,
            'net_weight_kg' => 720.5,
            'price' => 2450.75,
            'moisture_content' => 11.2,
            'processing_date' => '2026-04-20',
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
            'drying_duration' => 14,
            'milling_status' => 'Milled',
            'screen_size' => '16/18',
            'defect_count' => 8,
            'cup_score' => 86.75,
            'notes' => 'Initial intake for quality review.',
            'farm_collection_ids' => [$collection->id],
        ]);

        $response->assertSessionHasNoErrors();
        $batch = Batch::query()->where('user_id', $user->id)->firstOrFail();

        $response->assertRedirect(route('batch.show', $batch));

        $this->assertSame('2026-04-20', $batch->processing_date->toDateString());

        $this->assertDatabaseHas('batches', [
            'user_id' => $user->id,
            'batch_number' => $batch->batch_number,
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 12,
            'weight' => 720.5,
            'price' => 2450.75,
            'moisture_content' => 11.2,
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
            'drying_duration' => 14,
            'milling_status' => 'Milled',
            'screen_size' => '16/18',
            'defect_count' => 8,
            'cup_score' => 86.75,
            'status' => 'received',
            'notes' => 'Initial intake for quality review.',
        ]);
    }

    public function test_batch_creation_requires_at_least_one_farm_collection(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)
            ->post(route('batch.store'), [
                'variety' => 'Bourbon',
                'warehouse_location' => 'Kampala Warehouse',
                'quantity_bags' => 12,
                'net_weight_kg' => 720.5,
                'price' => 2450.75,
                'processing_date' => '2026-04-20',
                'processing_method' => 'Washed',
                'drying_method' => 'Raised beds',
            ])
            ->assertSessionHasErrors('farm_collection_ids');

        $this->assertDatabaseCount('batches', 0);
    }

    public function test_authenticated_users_can_store_a_batch_with_multiple_farm_collections(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Sipi Falls Farm']);
        $collections = collect(['COL-2026-101', 'COL-2026-102'])->map(fn (string $code): FarmCollection => FarmCollection::query()->create([
            'user_id' => $user->id,
            'farm_id' => $farm->id,
            'collection_code' => $code,
            'status' => 'pending',
            'collection_date' => '2026-04-20',
            'coffee_type' => 'Arabica',
            'quantity' => 1000,
            'unit' => 'kg',
        ]));

        $response = $this->actingAs($user)->post(route('batch.store'), [
            'variety' => 'Arabica',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity_bags' => 18,
            'net_weight_kg' => 1800,
            'price' => 3650,
            'processing_date' => '2026-04-20',
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
            'farm_collection_ids' => $collections->pluck('id')->all(),
        ]);

        $batch = Batch::query()->where('user_id', $user->id)->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('batch.show', $batch));
        $this->assertSame(2, $batch->batchFarmCollections()->count());
        $this->assertSame(2, FarmCollection::query()->where('farm_id', $farm->id)->where('status', 'processing')->count());
    }

    public function test_only_the_creator_can_view_the_batch_profile(): void
    {
        $creator = $this->userWithProfile();
        $otherUser = $this->userWithProfile();

        $batch = Batch::query()->create([
            'user_id' => $creator->id,
            'batch_number' => 'BATCH-2026-002',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 8,
            'weight' => 480,
            'status' => 'received',
        ]);

        $this->actingAs($creator)
            ->get(route('batch.show', $batch))
            ->assertOk();

        $this->actingAs($otherUser)
            ->get(route('batch.show', $batch))
            ->assertForbidden();
    }

    public function test_batch_profile_displays_all_linked_farm_collections(): void
    {
        $creator = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $creator->id, 'name' => 'Mount Elgon Heights']);

        $batch = Batch::query()->create([
            'user_id' => $creator->id,
            'batch_number' => 'BATCH-2026-200',
            'variety' => 'Arabica SL-14',
            'warehouse_location' => 'Ventilated Silo',
            'quantity' => 12,
            'weight' => 4200,
            'price' => 5400,
            'moisture_content' => 11.2,
            'processing_date' => '2026-04-20',
            'processing_method' => 'Washed',
            'drying_method' => 'Raised African Beds',
            'drying_duration' => 36,
            'defect_count' => 2,
            'cup_score' => 87.2,
            'status' => 'verified',
        ]);

        foreach (['COL-PROFILE-01', 'COL-PROFILE-02'] as $code) {
            $collection = FarmCollection::query()->create([
                'user_id' => $creator->id,
                'farm_id' => $farm->id,
                'collection_code' => $code,
                'status' => 'processing',
                'collection_date' => '2026-04-20',
                'coffee_type' => 'Arabica',
                'quantity' => 100,
                'unit' => 'kg',
            ]);

            BatchFarmCollection::query()->create([
                'batch_id' => $batch->id,
                'farm_collection_id' => $collection->id,
                'farm_collection_code' => $collection->collection_code,
                'user_id' => $creator->id,
                'status' => 'processing',
            ]);
        }

        $response = $this->actingAs($creator)->get(route('batch.show', $batch));

        $response->assertOk();
        $response->assertSee('Batch/BatchProfile');
        $response->assertSee('Mount Elgon Heights');
        $response->assertSee('COL-PROFILE-01');
        $response->assertSee('COL-PROFILE-02');
    }

    public function test_the_creator_can_update_batch_data(): void
    {
        $creator = $this->userWithProfile();

        $batch = Batch::query()->create([
            'user_id' => $creator->id,
            'batch_number' => 'BATCH-2026-005',
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 10,
            'weight' => 600,
            'price' => 2100,
            'processing_date' => '2026-04-19',
            'processing_method' => 'Natural',
            'drying_method' => 'Patio',
            'status' => 'received',
        ]);

        $response = $this->actingAs($creator)->patch(route('batch.update', $batch), [
            'batch_number' => 'BATCH-2026-005-UPDATED',
            'variety' => 'Geisha',
            'warehouse_location' => 'Entebbe Warehouse',
            'quantity_bags' => 14,
            'net_weight_kg' => 820.5,
            'price' => 2780.25,
            'moisture_content' => 10.8,
            'processing_date' => '2026-04-20',
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
            'drying_duration' => 12,
            'milling_status' => 'Ready for grading',
            'screen_size' => '17/18',
            'defect_count' => 5,
            'cup_score' => 89.25,
            'notes' => 'Updated after warehouse review.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'batch_number' => 'BATCH-2026-005-UPDATED',
            'variety' => 'Geisha',
            'warehouse_location' => 'Entebbe Warehouse',
            'quantity' => 14,
            'weight' => 820.5,
            'price' => 2780.25,
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
            'milling_status' => 'Ready for grading',
        ]);
    }

    public function test_batch_with_lot_allocation_cannot_be_reduced_or_renumbered(): void
    {
        $creator = $this->userWithProfile();
        $batch = Batch::query()->create([
            'user_id' => $creator->id,
            'batch_number' => 'BATCH-TRACE-001',
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 10,
            'weight' => 600,
            'price' => 2100,
            'processing_date' => '2026-04-19',
            'processing_method' => 'Natural',
            'drying_method' => 'Patio',
            'status' => 'assigned_to_lot',
        ]);
        $lot = Lot::query()->create([
            'user_id' => $creator->id,
            'lot_number' => 'LOT-TRACE-001',
            'process' => 'Washed',
            'grade' => 'A1',
            'quantity_bags' => 10,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 600,
            'status' => 'draft',
        ]);
        LotBatch::query()->create([
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => 600,
            'user_id' => $creator->id,
        ]);

        $payload = [
            'batch_number' => $batch->batch_number,
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity_bags' => 10,
            'price' => 2100,
            'processing_date' => '2026-04-19',
            'processing_method' => 'Natural',
            'drying_method' => 'Patio',
        ];

        $this->actingAs($creator)->patch(route('batch.update', $batch), [
            ...$payload,
            'net_weight_kg' => 599,
        ])->assertSessionHasErrors('net_weight_kg');

        $this->actingAs($creator)->patch(route('batch.update', $batch), [
            ...$payload,
            'batch_number' => 'BATCH-TRACE-RENAMED',
            'net_weight_kg' => 600,
        ])->assertSessionHasErrors('batch_number');

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'batch_number' => 'BATCH-TRACE-001',
            'weight' => 600,
        ]);
        $this->assertDatabaseHas('lot_batch', [
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => 'BATCH-TRACE-001',
            'allocation_kg' => 600,
        ]);
    }

    public function test_non_creators_cannot_update_batch_data(): void
    {
        $creator = $this->userWithProfile();
        $otherUser = $this->userWithProfile();

        $batch = Batch::query()->create([
            'user_id' => $creator->id,
            'batch_number' => 'BATCH-2026-006',
            'variety' => 'Bourbon',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 10,
            'weight' => 600,
            'price' => 2100,
            'processing_date' => '2026-04-19',
            'processing_method' => 'Natural',
            'drying_method' => 'Patio',
            'status' => 'received',
        ]);

        $this->actingAs($otherUser)
            ->patch(route('batch.update', $batch), [
                'batch_number' => 'BATCH-2026-006-UPDATED',
                'variety' => 'Geisha',
                'warehouse_location' => 'Entebbe Warehouse',
                'quantity_bags' => 14,
                'net_weight_kg' => 820.5,
                'price' => 2780.25,
                'processing_date' => '2026-04-20',
                'processing_method' => 'Washed',
                'drying_method' => 'Raised beds',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'batch_number' => 'BATCH-2026-006',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function userWithProfile(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
