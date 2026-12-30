<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 20, 4);
            $table->char('currency', 3);
            $table->string('payment_method', 64);
            $table->string('status', 24)->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->uuid('idempotency_key');
            $table->timestamps();

            $table->unique(['buyer_id', 'idempotency_key'], 'payments_buyer_idempotency_uq');
            $table->index(['status', 'confirmed_at'], 'payments_status_confirmed_ix');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('payment_id')->nullable()->after('id')->constrained('payments')->restrictOnDelete();
            $table->index(['payment_id', 'seller_id'], 'orders_payment_seller_ix');
        });

        Schema::create('seller_settlements', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 20, 4);
            $table->char('currency', 3);
            $table->timestamp('payment_confirmed_at');
            $table->timestamp('scheduled_at');
            $table->timestamp('settled_at')->nullable();
            $table->string('status', 24)->default('scheduled');
            $table->text('failure_reason')->nullable();
            $table->boolean('is_demo')->default(true);
            $table->timestamps();

            $table->index(['status', 'scheduled_at'], 'seller_settlements_due_ix');
            $table->index(['seller_id', 'status'], 'seller_settlements_seller_status_ix');
            $table->index(['payment_id', 'status'], 'seller_settlements_payment_status_ix');
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Demo payment and settlement records are financial history. Restore a verified database backup instead of rolling back this migration.'
        );
    }
};
