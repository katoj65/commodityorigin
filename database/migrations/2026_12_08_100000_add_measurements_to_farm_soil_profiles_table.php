<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_soil_profiles', function (Blueprint $table): void {
            $table->decimal('soil_ph', 4, 2)->nullable();
            $table->string('drainage')->nullable();
            $table->string('fertility_classification')->nullable();
            $table->decimal('organic_matter_percentage', 5, 2)->nullable();
            $table->string('data_source')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('farm_soil_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'soil_ph', 'drainage', 'fertility_classification',
                'organic_matter_percentage', 'data_source',
            ]);
        });
    }
};
