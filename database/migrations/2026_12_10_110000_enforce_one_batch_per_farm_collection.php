<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateAssignments = DB::table('batch_farm_collection')
            ->select('farm_collection_id')
            ->groupBy('farm_collection_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateAssignments) {
            throw new \RuntimeException(
                'Cannot enforce one batch per farm collection: duplicate assignments exist in batch_farm_collection. Reconcile them before retrying this migration.'
            );
        }

        Schema::table('batch_farm_collection', function (Blueprint $table): void {
            $table->unique('farm_collection_id', 'batch_farm_collection_collection_unique');
        });
    }

    public function down(): void
    {
        Schema::table('batch_farm_collection', function (Blueprint $table): void {
            $table->dropUnique('batch_farm_collection_collection_unique');
        });
    }
};
