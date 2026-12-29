<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_add_request_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_token')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('cartable_type', 80);
            $table->unsignedBigInteger('cartable_id');
            $table->foreignId('cart_item_id')->nullable()->constrained('cart_items')->nullOnDelete();
            $table->decimal('quantity', 12, 2)->unsigned();
            $table->char('payload_hash', 64);
            $table->json('response_payload');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['cartable_type', 'cartable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_add_request_receipts');
    }
};
