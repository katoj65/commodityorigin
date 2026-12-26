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

    public function test_buyer_seller_can_open_batch_creation_and_buyer_cannot_access_inventory_batches(): void
    {
        $combined = $this->userWithProfile(['trade_role' => 'buyer_seller']);
        $buyer = $this->userWithProfile(['trade_role' => 'buyer']);

        $this->actingAs($combined)->get(route('batch.create'))->assertOk();
        $this->actingAs($combined)->get(route('batch.index'))->assertOk();

        $this->actingAs($buyer)->get(route('batch.index'))->assertForbidden();
        $this->actingAs($buyer)->get(route('batch.create'))->assertForbidden();
        $this->actingAs($buyer)->post(route('batch.store'), [])->assertForbidden();
    }

    public function test_admin_batch_directory_includes_records_from_all_users(): void
    {
        $admin = $this->userWithProfile(['role' => 'admin']);
        $seller = $this->userWithProfile(['trade_role' => 'seller']);

        foreach ([[$admin, 'ADMIN-BATCH-1'], [$seller, 'SELLER-BATCH-1']] as [$owner, $number]) {
            Batch::query()->create([
                'user_id' => $owner->id,
                'batch_number' => $number,
                'warehouse_location' => 'Kampala',
                'quantity' => 1,
                'weight' => 60,
                'status' => 'received',
            ]);
        }

        $this->actingAs($admin)->get(route('batch.index'))
            ->assertOk()
            ->assertSee('ADMIN-BATCH-1')
            ->assertSee('SELLER-BATCH-1')
            ->assertSessionHasNoErrors();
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

    public function test_one_collection_can_be_partially_allocated_to_multiple_batches_with_loss_and_yield_recorded(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Sipi Falls Farm']);
        $collection = FarmCollection::query()->create([
            'user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-SPLIT-01',
            'status' => 'pending', 'collection_date' => '2026-04-20', 'coffee_type' => 'Arabica',
            'quantity' => 1000, 'unit' => 'kg',
        ]);

        $first = $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([
            ['farm_collection_id' => $collection->id, 'input_quantity' => 400, 'input_unit' => 'kg'],
        ], 380));
        $first->assertSessionHasNoErrors();

        $second = $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([
            ['farm_collection_id' => $collection->id, 'input_quantity' => 350, 'input_unit' => 'kg'],
        ], 330));
        $second->assertSessionHasNoErrors();

        $links = BatchFarmCollection::query()->where('farm_collection_id', $collection->id)->orderBy('id')->get();
        $this->assertCount(2, $links);
        $this->assertSame('400.000', $links[0]->input_quantity);
        $this->assertSame('kg', $links[0]->input_unit);
        $this->assertSame('400.000', $links[0]->input_weight_kg);
        $this->assertSame('350.000', $links[1]->input_quantity);
        $this->assertSame(250.0, (float) app(\App\Services\BatchService::class)->availableFarmCollections($user->id)->firstWhere('id', $collection->id)->available_quantity);
        $batch = Batch::query()->latest('id')->firstOrFail();
        $this->assertSame(330.0, (float) $batch->weight);
        $this->assertSame(20.0, (float) $links[1]->input_weight_kg - (float) $batch->weight, 'Processing loss is derived from input and output measurements.');
        $this->assertSame($user->id, $links[0]->user_id);
        $this->assertNotNull($links[0]->allocation_date);
    }

    public function test_multiple_collections_can_contribute_partial_quantities_to_one_batch(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Mount Elgon Farm']);
        $first = FarmCollection::query()->create(['user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-MIX-01', 'status' => 'pending', 'collection_date' => '2026-04-20', 'coffee_type' => 'Arabica', 'quantity' => 500, 'unit' => 'kg']);
        $second = FarmCollection::query()->create(['user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-MIX-02', 'status' => 'pending', 'collection_date' => '2026-04-21', 'coffee_type' => 'Arabica', 'quantity' => 400, 'unit' => 'kg']);

        $response = $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([
            ['farm_collection_id' => $first->id, 'input_quantity' => 300, 'input_unit' => 'kg'],
            ['farm_collection_id' => $second->id, 'input_quantity' => 200, 'input_unit' => 'kg'],
        ], 470));

        $response->assertSessionHasNoErrors();
        $batch = Batch::query()->firstOrFail();
        $this->assertSame(2, $batch->batchFarmCollections()->count());
        $this->assertSame(500.0, (float) $batch->batchFarmCollections()->sum('input_quantity'));
        $this->assertSame(94.0, round(((float) $batch->weight / (float) $batch->batchFarmCollections()->sum('input_weight_kg')) * 100, 2));
    }

    public function test_collection_over_allocation_is_rejected_after_a_partial_batch_allocation(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Kigezi Farm']);
        $collection = FarmCollection::query()->create(['user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-OVER-01', 'status' => 'pending', 'collection_date' => '2026-04-20', 'coffee_type' => 'Arabica', 'quantity' => 1000, 'unit' => 'kg']);
        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([['farm_collection_id' => $collection->id, 'input_quantity' => 400, 'input_unit' => 'kg']], 390))->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([['farm_collection_id' => $collection->id, 'input_quantity' => 650, 'input_unit' => 'kg']], 640))
            ->assertSessionHasErrors('collection_allocations');

        $this->assertDatabaseCount('batches', 1);
        $this->assertSame(400.0, (float) $collection->batchFarmCollections()->sum('input_quantity'));
    }

    public function test_unknown_bag_conversion_requires_measured_weight_and_excess_output_requires_reason(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Ruwenzori Farm']);
        $collection = FarmCollection::query()->create(['user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-BAG-01', 'status' => 'pending', 'collection_date' => '2026-04-20', 'coffee_type' => 'Robusta', 'quantity' => 10, 'unit' => 'bags']);

        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([['farm_collection_id' => $collection->id, 'input_quantity' => 2, 'input_unit' => 'bags']], 50))
            ->assertSessionHasErrors('collection_allocations');
        $this->assertDatabaseCount('batches', 0);

        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([['farm_collection_id' => $collection->id, 'input_quantity' => 2, 'input_unit' => 'bags', 'input_weight_kg' => 60]], 65))
            ->assertSessionHasErrors('yield_adjustment_reason');
        $this->assertDatabaseCount('batches', 0);

        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([['farm_collection_id' => $collection->id, 'input_quantity' => 2, 'input_unit' => 'bags', 'input_weight_kg' => 60]], 65, 'Moisture loss was measured after initial intake.'))
            ->assertSessionHasNoErrors();

        $link = BatchFarmCollection::query()->firstOrFail();
        $this->assertSame('2.000', $link->input_quantity);
        $this->assertSame('60.000', $link->input_weight_kg);
        $this->assertSame('Moisture loss was measured after initial intake.', $link->batch->yield_adjustment_reason);
    }

    public function test_known_pound_conversion_and_collection_to_batch_to_lot_traceability_are_preserved(): void
    {
        $user = $this->userWithProfile();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Rwenzori Heights']);
        $collection = FarmCollection::query()->create(['user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-TRACE-01', 'status' => 'pending', 'collection_date' => '2026-04-20', 'coffee_type' => 'Robusta', 'quantity' => 100, 'unit' => 'lbs']);

        $this->actingAs($user)->post(route('batch.store'), $this->batchPayload([
            ['farm_collection_id' => $collection->id, 'input_quantity' => 100, 'input_unit' => 'lbs'],
        ], 40))->assertSessionHasNoErrors();

        $batch = Batch::query()->firstOrFail();
        $link = $batch->batchFarmCollections()->firstOrFail();
        $this->assertEqualsWithDelta(45.359, (float) $link->input_weight_kg, 0.001);
        $this->actingAs($user)->get(route('batch.show', $batch))
            ->assertInertia(fn ($page) => $page
                ->where('batch.input_weight_kg', 45.359)
                ->where('batch.processing_loss_kg', 5.359)
                ->where('batch.yield_percentage', 88.19));

        $lot = Lot::query()->create([
            'user_id' => $user->id, 'lot_number' => 'LOT-TRACE-01', 'process' => 'Washed', 'grade' => 'A1',
            'quantity_bags' => 1, 'bag_weight_kg' => 40, 'net_weight_kg' => 40, 'status' => 'draft',
        ]);
        app(\App\Services\LotService::class)->attachBatch($lot, $batch, $user->id, 40);

        $this->assertDatabaseHas('lot_batch', ['lot_id' => $lot->id, 'batch_id' => $batch->id, 'allocation_kg' => 40]);
        $this->assertDatabaseHas('batch_farm_collection', ['batch_id' => $batch->id, 'farm_collection_id' => $collection->id, 'input_unit' => 'lbs']);
        $this->assertDatabaseHas('lot_batch_farm_collection', ['lot_id' => $lot->id, 'batch_id' => $batch->id, 'farm_collection_id' => $collection->id]);
    }

    /** @param array<int, array<string, mixed>> $allocations @return array<string, mixed> */
    private function batchPayload(array $allocations, float $outputKg, ?string $yieldReason = null): array
    {
        return [
            'variety' => 'Arabica', 'warehouse_location' => 'Kampala Warehouse', 'quantity_bags' => 10,
            'net_weight_kg' => $outputKg, 'price' => 100, 'processing_date' => '2026-04-20',
            'processing_method' => 'Washed', 'drying_method' => 'Raised beds',
            'collection_allocations' => $allocations, 'yield_adjustment_reason' => $yieldReason,
        ];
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
        $user = User::factory()->create(['trade_role' => 'seller', ...$attributes]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }
}
