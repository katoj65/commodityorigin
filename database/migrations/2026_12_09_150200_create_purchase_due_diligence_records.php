<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_due_diligence_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('purchase_due_diligence_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_agreement_id')->unique()->constrained('purchase_agreements')->restrictOnDelete();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('not_started');
            $table->text('review_notes')->nullable();
            $table->text('request_message')->nullable();
            $table->string('requested_from_role', 12)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'updated_at'], 'purchase_review_status_updated_ix');
        });

        Schema::create('purchase_due_diligence_review_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('purchase_due_diligence_review_id');
            $table->foreign('purchase_due_diligence_review_id', 'pdd_review_items_review_fk')->references('id')->on('purchase_due_diligence_reviews')->restrictOnDelete();
            $table->foreignId('checklist_item_id')->nullable()->constrained('purchase_due_diligence_checklist_items')->nullOnDelete();
            $table->string('checklist_name');
            $table->string('status', 24)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['purchase_due_diligence_review_id', 'checklist_name'], 'purchase_review_item_name_uq');
        });

        Schema::create('purchase_transaction_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('purchase_agreement_id')->nullable()->constrained('purchase_agreements')->restrictOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 64);
            $table->text('description')->nullable();
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
            $table->index(['lot_request_id', 'category'], 'purchase_doc_request_category_ix');
        });

        Schema::create('purchase_transaction_acknowledgements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->unsignedBigInteger('purchase_agreement_id');
            $table->unique('purchase_agreement_id', 'pt_ack_agreement_uq');
            $table->foreign('purchase_agreement_id', 'pt_ack_agreement_fk')->references('id')->on('purchase_agreements')->restrictOnDelete();
            $table->string('transaction_reference', 40);
            $table->unique('transaction_reference', 'pt_ack_reference_uq');
            $table->unsignedBigInteger('administrator_user_id');
            $table->foreign('administrator_user_id', 'pt_ack_admin_user_fk')->references('id')->on('users')->restrictOnDelete();
            $table->string('due_diligence_outcome', 24);
            $table->text('review_notes')->nullable();
            $table->timestamp('acknowledged_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'purchase_transaction_acknowledgements',
            'purchase_transaction_documents',
            'purchase_due_diligence_review_items',
            'purchase_due_diligence_reviews',
            'purchase_due_diligence_checklist_items',
        ] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Cannot roll back while {$table} contains records.");
            }
        }

        Schema::dropIfExists('purchase_transaction_acknowledgements');
        Schema::dropIfExists('purchase_transaction_documents');
        Schema::dropIfExists('purchase_due_diligence_review_items');
        Schema::dropIfExists('purchase_due_diligence_reviews');
        Schema::dropIfExists('purchase_due_diligence_checklist_items');
    }
};
