<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lot_batch', 'previous_batch_status')) {
            Schema::table('lot_batch', function (Blueprint $table): void {
                // Preserve the original status for traceability and any future
                // controlled correction workflow. Existing duplicate batch
                // links prevent a safe unique constraint, so application
                // writes serialize and validate assignments instead.
                $table->string('previous_batch_status')->nullable()->after('batch_number');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('lot_batch', 'previous_batch_status')) {
            return;
        }

        if (DB::table('lot_batch')->whereNotNull('previous_batch_status')->exists()) {
            throw new RuntimeException(
                'Cannot roll back previous_batch_status while assignment history is recorded. Export or reconcile the status history first.'
            );
        }

        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->dropColumn('previous_batch_status');
        });
    }
};
