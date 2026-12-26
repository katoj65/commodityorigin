<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace cascade deletion with RESTRICT so deleting a lot, batch or
     * linking account cannot silently erase traceability history.
     * Existing links are preserved; no data cleanup is performed.
     */
    public function up(): void
    {
        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->dropForeign(['lot_id']);
            $table->dropForeign(['batch_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->foreign('lot_id')->references('id')->on('lots')->restrictOnDelete();
            $table->foreign('batch_id')->references('id')->on('batches')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->dropForeign(['lot_id']);
            $table->dropForeign(['batch_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('lot_batch', function (Blueprint $table): void {
            $table->foreign('lot_id')->references('id')->on('lots')->cascadeOnDelete();
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
