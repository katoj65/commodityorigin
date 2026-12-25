<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Farm;
use App\Models\FarmCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MeasuredCollectionAllocationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_collection_batch_links_are_backfilled_and_can_be_rolled_forward_again(): void
    {
        $user = User::factory()->create();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Legacy Farm']);
        $collection = FarmCollection::query()->create([
            'user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-LEGACY-MIGRATION',
            'status' => 'processing', 'collection_date' => '2026-12-01', 'coffee_type' => 'Arabica', 'quantity' => 100, 'unit' => 'lbs',
        ]);
        $batch = Batch::query()->create(['user_id' => $user->id, 'batch_number' => 'BATCH-LEGACY-MIGRATION', 'warehouse_location' => 'Kampala', 'quantity' => 1, 'weight' => 40]);
        $link = BatchFarmCollection::query()->create(['batch_id' => $batch->id, 'farm_collection_id' => $collection->id, 'user_id' => $user->id, 'status' => 'processing']);
        $migration = require database_path('migrations/2026_12_25_120000_add_measured_collection_batch_allocations.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('batch_farm_collection', 'input_quantity'));
        $migration->up();

        $legacyLink = BatchFarmCollection::query()->findOrFail($link->id);
        $this->assertSame('100.000', $legacyLink->input_quantity);
        $this->assertSame('lbs', $legacyLink->input_unit);
        $this->assertEqualsWithDelta(45.359, (float) $legacyLink->input_weight_kg, 0.001);
        $this->assertSame('2026-12-25', $legacyLink->allocation_date->toDateString());
        $this->assertTrue($legacyLink->metadata['legacy_backfill']);
    }

    public function test_rollback_refuses_to_remove_multi_batch_collection_history_without_changing_schema_or_rows(): void
    {
        $user = User::factory()->create();
        $farm = Farm::query()->create(['user_id' => $user->id, 'name' => 'Shared Farm']);
        $collection = FarmCollection::query()->create([
            'user_id' => $user->id, 'farm_id' => $farm->id, 'collection_code' => 'COL-ROLLBACK-GUARD',
            'status' => 'processing', 'collection_date' => '2026-12-01', 'coffee_type' => 'Arabica', 'quantity' => 100, 'unit' => 'kg',
        ]);
        foreach (['BATCH-ROLLBACK-A', 'BATCH-ROLLBACK-B'] as $number) {
            $batch = Batch::query()->create(['user_id' => $user->id, 'batch_number' => $number, 'warehouse_location' => 'Kampala', 'quantity' => 1, 'weight' => 40]);
            BatchFarmCollection::query()->create(['batch_id' => $batch->id, 'farm_collection_id' => $collection->id, 'user_id' => $user->id, 'status' => 'processing', 'input_quantity' => 30, 'input_unit' => 'kg', 'input_weight_kg' => 30, 'allocation_date' => '2026-12-20']);
        }

        $migration = require database_path('migrations/2026_12_25_120000_add_measured_collection_batch_allocations.php');
        try {
            $migration->down();
            $this->fail('Rollback must refuse to collapse collection links from multiple batches.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('multiple batches', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('batch_farm_collection', 'input_quantity'));
        $this->assertSame(2, BatchFarmCollection::query()->where('farm_collection_id', $collection->id)->count());
        $this->assertDatabaseHas('batch_farm_collection', ['farm_collection_id' => $collection->id, 'input_quantity' => 30]);
    }
}
