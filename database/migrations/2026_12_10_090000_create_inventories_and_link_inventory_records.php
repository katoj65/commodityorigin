<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('pending_activation')->index();
            $table->string('activation_code_hash')->nullable();
            $table->timestamp('activation_code_expires_at')->nullable();
            $table->unsignedTinyInteger('activation_attempts')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        foreach (['farm_collections', 'batches', 'lots'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('inventory_id')->nullable()->constrained('inventories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['lots', 'batches', 'farm_collections'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('inventory_id');
            });
        }

        Schema::dropIfExists('inventories');
    }
};
