<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batch_farm_collection', function (Blueprint $table): void {
            $table->decimal('input_quantity', 14, 3)->nullable();
            $table->string('input_unit', 20)->nullable();
            $table->decimal('input_weight_kg', 14, 3)->nullable();
            $table->date('allocation_date')->nullable();
            $table->json('metadata')->nullable();
            $table->index('farm_collection_id', 'bfc_collection_lookup_idx');
        });

        // Preserve historical links as full-collection allocations. Bag
        // weights remain unknown unless the source data recorded them.
        DB::table('batch_farm_collection')
            ->join('farm_collections', 'farm_collections.id', '=', 'batch_farm_collection.farm_collection_id')
            ->join('batches', 'batches.id', '=', 'batch_farm_collection.batch_id')
            ->select('batch_farm_collection.id', 'batch_farm_collection.created_at', 'farm_collections.quantity', 'farm_collections.unit', 'batches.processing_date')
            ->orderBy('batch_farm_collection.id')
            ->chunk(200, function ($links): void {
                foreach ($links as $link) {
                    $unit = strtolower(trim((string) $link->unit));
                    $quantity = (float) $link->quantity;
                    $weightKg = match ($unit) {
                        'kg', 'kilogram', 'kilograms' => $quantity,
                        'lbs', 'lb', 'pound', 'pounds' => $quantity * 0.45359237,
                        'mt', 'tonne', 'tonnes', 'metric tonne', 'metric tonnes' => $quantity * 1000,
                        default => null,
                    };

                    DB::table('batch_farm_collection')->where('id', $link->id)->update([
                        'input_quantity' => $link->quantity,
                        'input_unit' => $link->unit,
                        'input_weight_kg' => $weightKg,
                        'allocation_date' => $link->processing_date
                            ?: ($link->created_at ? substr((string) $link->created_at, 0, 10) : now()->toDateString()),
                        'metadata' => json_encode(['legacy_backfill' => true]),
                    ]);
                }
            });

        Schema::table('batches', function (Blueprint $table): void {
            $table->text('yield_adjustment_reason')->nullable();
        });

        // Keep a non-unique child-side index available for the existing FK,
        // then replace the collection-only uniqueness with pair uniqueness.
        $mysql = DB::connection()->getDriverName() === 'mysql';
        if ($mysql) {
            Schema::table('batch_farm_collection', function (Blueprint $table): void {
                $table->dropForeign(['farm_collection_id']);
            });
        }

        Schema::table('batch_farm_collection', function (Blueprint $table): void {
            $table->dropUnique('batch_farm_collection_collection_unique');
            $table->index(['farm_collection_id', 'batch_id'], 'bfc_collection_batch_idx');
        });

        if ($mysql) {
            Schema::table('batch_farm_collection', function (Blueprint $table): void {
                $table->foreign('farm_collection_id')->references('id')->on('farm_collections')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        $sharedCollections = DB::table('batch_farm_collection')
            ->select('farm_collection_id')
            ->groupBy('farm_collection_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($sharedCollections) {
            throw new RuntimeException('Cannot roll back measured collection allocations while a collection is linked to multiple batches. Consolidate those links before retrying.');
        }

        $mysql = DB::connection()->getDriverName() === 'mysql';
        if ($mysql) {
            Schema::table('batch_farm_collection', function (Blueprint $table): void {
                $table->dropForeign(['farm_collection_id']);
            });
        }

        Schema::table('batch_farm_collection', function (Blueprint $table): void {
            $table->dropIndex('bfc_collection_batch_idx');
            $table->unique('farm_collection_id', 'batch_farm_collection_collection_unique');
            $table->dropIndex('bfc_collection_lookup_idx');
            $table->dropColumn(['input_quantity', 'input_unit', 'input_weight_kg', 'allocation_date', 'metadata']);
        });

        if ($mysql) {
            Schema::table('batch_farm_collection', function (Blueprint $table): void {
                $table->foreign('farm_collection_id')->references('id')->on('farm_collections')->cascadeOnDelete();
            });
        }

        Schema::table('batches', function (Blueprint $table): void {
            $table->dropColumn('yield_adjustment_reason');
        });
    }
};
