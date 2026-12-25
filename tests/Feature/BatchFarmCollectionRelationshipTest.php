<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\Inventory;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BatchFarmCollectionRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_supports_multiple_measured_allocations_from_a_collection(): void
    {
        $indexes = collect(Schema::getIndexes('batch_farm_collection'));
        $this->assertFalse($indexes->contains(fn (array $index): bool => $index['name'] === 'batch_farm_collection_collection_unique'));
        $index = $indexes->first(fn (array $index): bool => $index['name'] === 'bfc_collection_batch_idx');

        $this->assertNotNull($index);
        $this->assertFalse($index['unique']);
        $this->assertSame(['farm_collection_id', 'batch_id'], $index['columns']);
        $this->assertTrue(Schema::hasColumns('batch_farm_collection', ['input_quantity', 'input_unit', 'input_weight_kg', 'allocation_date', 'metadata']));
    }

    public function test_batch_creation_attaches_multiple_pending_collections_and_transitions_them_to_processing(): void
    {
        $user = $this->user();
        $first = $this->collection($user, 'COL-2026-ONE');
        $second = $this->collection($user, 'COL-2026-TWO');

        $response = $this->actingAs($user)->post(route('batch.store'), [
            ...$this->batchPayload(),
            'farm_collection_ids' => [$first->id, $second->id],
        ]);

        $response->assertSessionHasNoErrors();
        $batch = Batch::query()->firstOrFail();
        $response->assertRedirect(route('batch.show', $batch));

        $this->assertDatabaseCount('batch_farm_collection', 2);
        foreach ([$first, $second] as $collection) {
            $this->assertDatabaseHas('farm_collections', ['id' => $collection->id, 'status' => 'processing']);
            $this->assertDatabaseHas('batch_farm_collection', [
                'batch_id' => $batch->id,
                'farm_collection_id' => $collection->id,
                'farm_collection_code' => $collection->collection_code,
                'status' => 'processing',
            ]);
        }
    }

    public function test_batch_created_from_inventory_returns_to_inventory_with_batches_tab_selected(): void
    {
        $user = $this->user();
        $inventory = Inventory::query()->create([
            'user_id' => $user->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);
        $collection = $this->collection($user, 'COL-2026-INVENTORY-BATCH', ['inventory_id' => $inventory->id]);

        $response = $this->actingAs($user)->post(route('inventory.batches.store'), [
            ...$this->batchPayload(),
            'farm_collection_ids' => [$collection->id],
        ]);

        $batch = Batch::query()->where('inventory_id', $inventory->id)->firstOrFail();
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('inventory.index', ['tab' => 'batches']));
        $this->assertDatabaseHas('batch_farm_collection', [
            'batch_id' => $batch->id,
            'farm_collection_id' => $collection->id,
        ]);
    }

    public function test_duplicate_collection_ids_are_attached_only_once(): void
    {
        $user = $this->user();
        $collection = $this->collection($user, 'COL-2026-DUP');

        $this->actingAs($user)->post(route('batch.store'), [
            ...$this->batchPayload(),
            'farm_collection_ids' => [$collection->id, $collection->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_farm_collection', 1);
    }

    public function test_batch_creation_rolls_back_when_any_selected_collection_is_unavailable(): void
    {
        $user = $this->user();
        $pending = $this->collection($user, 'COL-2026-PENDING');
        $processing = $this->collection($user, 'COL-2026-PROCESSING', ['status' => 'archived']);

        $this->actingAs($user)->post(route('batch.store'), [
            ...$this->batchPayload(),
            'farm_collection_ids' => [$pending->id, $processing->id],
        ])->assertSessionHasErrors('collection_allocations');

        $this->assertDatabaseCount('batches', 0);
        $this->assertDatabaseCount('batch_farm_collection', 0);
        $this->assertDatabaseHas('farm_collections', ['id' => $pending->id, 'status' => 'pending']);
    }

    public function test_fully_allocated_legacy_collection_cannot_be_attached_again(): void
    {
        $user = $this->user();
        $collection = $this->collection($user, 'COL-2026-TAKEN');
        $existingBatch = $this->batch($user, 'BATCH-EXISTING');
        BatchFarmCollection::query()->create([
            'batch_id' => $existingBatch->id,
            'farm_collection_id' => $collection->id,
            'farm_collection_code' => $collection->collection_code,
            'user_id' => $user->id,
            'status' => 'processing',
        ]);

        $this->actingAs($user)->post(route('batch.store'), [
            ...$this->batchPayload(),
            'farm_collection_ids' => [$collection->id],
        ])->assertSessionHasErrors('collection_allocations');

        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('batch_farm_collection', 1);
    }

    public function test_existing_batch_can_receive_multiple_additional_pending_collections(): void
    {
        $user = $this->user();
        $batch = $this->batch($user, 'BATCH-ATTACH');
        $first = $this->collection($user, 'COL-2026-ADD1', ['quantity' => 300]);
        $second = $this->collection($user, 'COL-2026-ADD2', ['quantity' => 300]);

        $this->actingAs($user)->post(route('batch.farm-collections.store', $batch), [
            'farm_collection_ids' => [$first->id, $second->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_farm_collection', 2);
        $this->assertDatabaseHas('farm_collections', ['id' => $first->id, 'status' => 'processing']);
        $this->assertDatabaseHas('farm_collections', ['id' => $second->id, 'status' => 'processing']);
    }

    public function test_a_collection_can_have_separate_partial_allocation_events_to_the_same_batch(): void
    {
        $user = $this->user();
        $batch = $this->batch($user, 'BATCH-PARTIAL-ATTACH');
        $batch->update(['weight' => 300]);
        $collection = $this->collection($user, 'COL-2026-PARTIAL-ATTACH', ['quantity' => 1000]);

        foreach ([350, 250] as $quantity) {
            $this->actingAs($user)->post(route('batch.farm-collections.store', $batch), [
                'collection_allocations' => [[
                    'farm_collection_id' => $collection->id,
                    'input_quantity' => $quantity,
                    'input_unit' => 'kg',
                ]],
            ])->assertSessionHasNoErrors();
        }

        $links = $batch->batchFarmCollections()->orderBy('id')->get();
        $this->assertCount(2, $links);
        $this->assertSame(600.0, (float) $links->sum('input_quantity'));
        $this->assertSame(400.0, (float) app(\App\Services\BatchService::class)->availableFarmCollections($user->id)->firstWhere('id', $collection->id)->available_quantity);
        $this->assertSame($user->id, $links->last()->user_id);
    }

    public function test_existing_batch_attachment_rolls_back_all_selected_collections_if_one_is_invalid(): void
    {
        $user = $this->user();
        $batch = $this->batch($user, 'BATCH-ROLLBACK-ATTACH');
        $pending = $this->collection($user, 'COL-2026-ATTACH-PENDING');
        $processing = $this->collection($user, 'COL-2026-ATTACH-PROCESSING', ['status' => 'archived']);

        $this->actingAs($user)->post(route('batch.farm-collections.store', $batch), [
            'farm_collection_ids' => [$pending->id, $processing->id],
        ])->assertSessionHasErrors('collection_allocations');

        $this->assertDatabaseCount('batch_farm_collection', 0);
        $this->assertDatabaseHas('farm_collections', ['id' => $pending->id, 'status' => 'pending']);
        $this->assertDatabaseHas('farm_collections', ['id' => $processing->id, 'status' => 'archived']);
    }

    public function test_non_owner_cannot_attach_collections_to_a_batch(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $batch = $this->batch($owner, 'BATCH-PRIVATE');
        $collection = $this->collection($owner, 'COL-2026-PRIVATE');

        $this->actingAs($other)->post(route('batch.farm-collections.store', $batch), [
            'farm_collection_ids' => [$collection->id],
        ])->assertForbidden();

        $this->assertDatabaseCount('batch_farm_collection', 0);
        $this->assertDatabaseHas('farm_collections', ['id' => $collection->id, 'status' => 'pending']);
    }

    /** @return array<string, mixed> */
    private function batchPayload(): array
    {
        return [
            'variety' => 'Arabica',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity_bags' => 10,
            'net_weight_kg' => 100,
            'price' => 2000,
            'processing_date' => now()->toDateString(),
            'processing_method' => 'Washed',
            'drying_method' => 'Raised beds',
        ];
    }

    private function batch(User $user, string $number): Batch
    {
        return Batch::query()->create([
            'user_id' => $user->id,
            'batch_number' => $number,
            'variety' => 'Arabica',
            'warehouse_location' => 'Kampala Warehouse',
            'quantity' => 10,
            'weight' => 600,
            'status' => 'received',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function user(array $attributes = []): User
    {
        $user = User::factory()->create(['trade_role' => 'seller', ...$attributes]);
        UserProfile::query()->create(['user_id' => $user->id]);

        return $user;
    }

    /** @param array<string, mixed> $overrides */
    private function collection(User $user, string $code, array $overrides = []): FarmCollection
    {
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Test Farm']);

        return FarmCollection::query()->create([
            'user_id' => $user->id,
            'farm_id' => $farm->id,
            'collection_code' => $code,
            'status' => 'pending',
            'collection_date' => now()->toDateString(),
            'coffee_type' => 'Arabica',
            'quantity' => 100,
            'unit' => 'kg',
            ...$overrides,
        ]);
    }
}
