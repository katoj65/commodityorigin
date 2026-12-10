<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deferred migration template. It is intentionally nested outside Laravel's
 * normal migration scan and must be promoted only after reviewed duplicates
 * have been resolved by an authorized, separately approved operation.
 */
return new class extends Migration
{
    public function up(): void
    {
        $conflict = DB::table('lot_batch')
            ->select('batch_id')
            ->groupBy('batch_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($conflict) {
            throw new RuntimeException(sprintf(
                'Cannot enforce one lot per batch while duplicate lot_batch links remain (example batch id %d). Complete administrator-reviewed reconciliation before retrying.',
                $conflict->batch_id,
            ));
        }

        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->unique('batch_id', 'lot_batch_batch_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->dropUnique('lot_batch_batch_id_unique');
        });
    }
};
