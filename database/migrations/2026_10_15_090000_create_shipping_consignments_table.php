<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_consignments', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('origin_region_id')->nullable()->constrained('coffee_growing_regions')->nullOnDelete();
            $table->foreignId('export_port_id')->nullable()->constrained('shipping_ports')->nullOnDelete();
            $table->foreignId('destination_port_id')->nullable()->constrained('shipping_ports')->nullOnDelete();
            $table->unsignedInteger('quantity_bags')->nullable();
            $table->unsignedInteger('net_weight_kg')->nullable();
            $table->string('packaging_format')->nullable();
            $table->string('transport_mode')->nullable();
            $table->date('target_ship_date')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status')->default('ready');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_consignments');
    }
};
