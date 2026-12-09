<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lot_request_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->restrictOnDelete();
            $table->foreignId('seller_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('market_id')->nullable()->constrained('markets')->nullOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->string('unit', 8)->default('kg');
            $table->decimal('unit_price', 14, 4);
            $table->string('currency', 3);
            $table->string('origin')->nullable();
            $table->date('available_from')->nullable();
            $table->string('delivery_terms')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('submitted');
            $table->timestamps();

            $table->unique(['lot_request_id', 'business_profile_id'], 'lot_request_quotes_request_business_unique');
            $table->index(['business_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('lot_requests')->exists()
            || \Illuminate\Support\Facades\DB::table('lot_request_quotes')->exists()) {
            throw new RuntimeException('Cannot safely roll back Buyer Requests while request or quotation records exist. Export and migrate the data before retrying rollback.');
        }

        Schema::dropIfExists('lot_request_quotes');
    }
};
