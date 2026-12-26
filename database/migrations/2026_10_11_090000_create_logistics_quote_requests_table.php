<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_quote_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->nullOnDelete();
            $table->foreignId('origin_region_id')->nullable()->constrained('coffee_growing_regions')->nullOnDelete();
            $table->string('origin_detail')->nullable();
            $table->foreignId('export_port_id')->nullable()->constrained('shipping_ports')->nullOnDelete();
            $table->foreignId('destination_port_id')->nullable()->constrained('shipping_ports')->nullOnDelete();
            $table->string('cargo_description')->nullable();
            $table->unsignedInteger('net_weight_kg')->nullable();
            $table->string('packaging_format')->nullable();
            $table->string('transport_mode')->nullable();
            $table->date('target_ship_date')->nullable();
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->decimal('quoted_amount', 12, 2)->nullable();
            $table->string('quoted_currency', 3)->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->foreignId('quoted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_quote_requests');
    }
};
