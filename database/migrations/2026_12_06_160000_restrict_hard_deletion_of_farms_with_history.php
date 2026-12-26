<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private array $dependentTables = [
        'farm_certifications',
        'farm_collections',
        'farm_crop_varieties',
        'farm_documents',
        'farm_soil_profiles',
        'farm_sustainability_practices',
        'user_farm_ownership',
    ];

    public function up(): void
    {
        foreach ($this->dependentTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['farm_id']);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('farm_id')
                    ->references('id')
                    ->on('farms')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->dependentTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['farm_id']);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('farm_id')
                    ->references('id')
                    ->on('farms')
                    ->cascadeOnDelete();
            });
        }
    }
};
