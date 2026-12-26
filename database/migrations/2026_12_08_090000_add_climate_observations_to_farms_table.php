<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table): void {
            $table->decimal('annual_rainfall_mm', 8, 2)->nullable();
            $table->decimal('average_temperature_c', 5, 2)->nullable();
            $table->decimal('minimum_temperature_c', 5, 2)->nullable();
            $table->decimal('maximum_temperature_c', 5, 2)->nullable();
            $table->decimal('relative_humidity_percent', 5, 2)->nullable();
            $table->unsignedSmallInteger('climate_reference_year')->nullable();
            $table->string('climate_data_source')->nullable();
            $table->text('climate_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('farms', function (Blueprint $table): void {
            $table->dropColumn([
                'annual_rainfall_mm', 'average_temperature_c', 'minimum_temperature_c',
                'maximum_temperature_c', 'relative_humidity_percent', 'climate_reference_year',
                'climate_data_source', 'climate_notes',
            ]);
        });
    }
};
