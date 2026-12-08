<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_crop_varieties', function (Blueprint $table): void {
            $table->dropUnique('farm_crop_varieties_farm_id_crop_variety_metadata_id_unique');
            $table->foreignId('crop_metadata_id')->nullable()->after('crop_name')
                ->constrained('crop_metadata')->restrictOnDelete();
            $table->dropForeign(['crop_variety_metadata_id']);
            $table->unsignedBigInteger('crop_variety_metadata_id')->nullable()->change();
            $table->foreign('crop_variety_metadata_id')->references('id')->on('crop_variety_metadata')->cascadeOnDelete();
            $table->unique(
                ['farm_id', 'crop_metadata_id', 'crop_variety_metadata_id'],
                'farm_crop_varieties_crop_allocation_unique',
            );
        });
    }

    public function down(): void
    {
        if (DB::table('farm_crop_varieties')->whereNull('crop_variety_metadata_id')->exists()) {
            throw new RuntimeException('Cannot roll back crop metadata while crop allocations without a catalogue variety exist.');
        }

        Schema::table('farm_crop_varieties', function (Blueprint $table): void {
            $table->dropUnique('farm_crop_varieties_crop_allocation_unique');
            $table->dropForeign(['crop_metadata_id']);
            $table->dropColumn('crop_metadata_id');
            $table->dropForeign(['crop_variety_metadata_id']);
            $table->unsignedBigInteger('crop_variety_metadata_id')->nullable(false)->change();
            $table->foreign('crop_variety_metadata_id')->references('id')->on('crop_variety_metadata')->cascadeOnDelete();
            $table->unique(['farm_id', 'crop_variety_metadata_id']);
        });
    }
};
