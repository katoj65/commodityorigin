<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('port_congestion_status', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipping_port_id')->unique()->constrained('shipping_ports')->cascadeOnDelete();
            $table->string('congestion_level')->default('low');
            $table->decimal('average_wait_days', 5, 1)->nullable();
            $table->unsignedInteger('vessels_waiting')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('port_congestion_status');
    }
};
