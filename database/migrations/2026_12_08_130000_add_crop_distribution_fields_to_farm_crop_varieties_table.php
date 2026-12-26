<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_crop_varieties', function (Blueprint $table): void {
            // Nullable to preserve historical variety links without inventing
            // crop names, area percentages, notes, or creator attribution.
            $table->string('crop_name', 100)->nullable()->after('crop_variety_metadata_id');
            $table->decimal('percentage_occupied', 5, 2)->nullable()->after('crop_name');
            $table->text('notes')->nullable()->after('percentage_occupied');
            $table->foreignId('created_by_user_id')->nullable()->after('notes')
                ->constrained('users')->nullOnDelete();
            $table->index(['farm_id', 'percentage_occupied'], 'farm_crop_varieties_allocation_index');
        });
    }

    public function down(): void
    {
        Schema::table('farm_crop_varieties', function (Blueprint $table): void {
            $table->dropIndex('farm_crop_varieties_allocation_index');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['crop_name', 'percentage_occupied', 'notes']);
        });
    }
};
