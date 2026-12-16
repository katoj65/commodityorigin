<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->uuid('submission_token')->unique();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->foreignId('lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('requester_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 12);
            $table->string('purpose', 40);
            $table->text('requirements')->nullable();
            $table->string('recipient_name', 160);
            $table->string('organisation', 160)->nullable();
            $table->string('contact_email', 190);
            $table->string('contact_phone', 60);
            $table->string('destination_country', 120);
            $table->string('city', 120);
            $table->string('delivery_address', 255);
            $table->string('postal_code', 40)->nullable();
            $table->string('delivery_method', 100)->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->string('sample_cost_preference', 24);
            $table->boolean('buyer_covers_shipping')->default(false);
            $table->text('commercial_notes')->nullable();
            $table->string('status', 32)->default('pending');
            $table->text('seller_response')->nullable();
            $table->text('preparation_notes')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->string('courier', 160)->nullable();
            $table->string('tracking_reference', 160)->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->text('dispatch_notes')->nullable();
            $table->foreignId('delivered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['requester_user_id', 'status', 'created_at'], 'sample_req_buyer_status_created_ix');
            $table->index(['seller_user_id', 'status', 'created_at'], 'sample_req_seller_status_created_ix');
            $table->index(['market_id', 'created_at'], 'sample_req_market_created_ix');
        });

        Schema::create('sample_request_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sample_request_id')->constrained('sample_requests')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 48);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('message')->nullable();
            $table->json('event_data')->nullable();
            $table->timestamps();
            $table->index(['sample_request_id', 'created_at'], 'sample_req_activity_created_ix');
        });

        Schema::create('sample_request_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sample_request_id')->constrained('sample_requests')->restrictOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('storage_path', 512);
            $table->string('original_name', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
            $table->index(['sample_request_id', 'created_at'], 'sample_req_document_created_ix');
        });
    }

    public function down(): void
    {
        foreach (['sample_request_documents', 'sample_request_activities', 'sample_requests'] as $table) {
            if (Schema::hasTable($table) && \Illuminate\Support\Facades\DB::table($table)->exists()) {
                throw new RuntimeException("Cannot roll back sample request history while {$table} contains records.");
            }
        }

        Schema::dropIfExists('sample_request_documents');
        Schema::dropIfExists('sample_request_activities');
        Schema::dropIfExists('sample_requests');
    }
};
