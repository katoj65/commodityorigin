<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_agreements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('lot_request_quote_id')->constrained('lot_request_quotes')->restrictOnDelete();
            $table->foreignId('lot_request_quote_version_id')->constrained('lot_request_quote_versions')->restrictOnDelete();
            $table->foreignId('previous_agreement_id')->nullable()->constrained('purchase_agreements')->nullOnDelete();
            $table->string('agreement_reference', 40)->unique();
            $table->unsignedSmallInteger('version');
            $table->string('status', 32)->default('draft');
            $table->json('agreement_data');
            $table->string('agreement_document_path')->nullable();
            $table->char('agreement_hash', 64)->nullable();
            $table->string('signed_document_path')->nullable();
            $table->char('signed_document_hash', 64)->nullable();
            $table->foreignId('generated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('first_signed_at')->nullable();
            $table->timestamp('fully_signed_at')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();
            $table->unique(['lot_request_id', 'version'], 'purchase_agreement_request_version_uq');
            $table->index(['status', 'created_at'], 'purchase_agreement_status_created_ix');
        });

        Schema::create('purchase_agreement_signatures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_agreement_id')->constrained('purchase_agreements')->restrictOnDelete();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->restrictOnDelete();
            $table->foreignId('signer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('party_role', 12);
            $table->string('signer_name');
            $table->string('signer_title')->nullable();
            $table->string('signature_method', 24)->default('typed_name');
            $table->string('signature_representation', 255);
            $table->boolean('consent_to_sign');
            $table->char('agreement_hash', 64);
            $table->json('audit_metadata')->nullable();
            $table->timestamp('signed_at');
            $table->timestamps();
            $table->unique(['purchase_agreement_id', 'party_role'], 'purchase_agreement_party_signature_uq');
            $table->index(['business_profile_id', 'signed_at'], 'purchase_signature_business_date_ix');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_agreement_signatures') && DB::table('purchase_agreement_signatures')->exists()) {
            throw new RuntimeException('Cannot roll back while purchase agreement signatures exist.');
        }
        if (Schema::hasTable('purchase_agreements') && DB::table('purchase_agreements')->exists()) {
            throw new RuntimeException('Cannot roll back while purchase agreements exist.');
        }

        Schema::dropIfExists('purchase_agreement_signatures');
        Schema::dropIfExists('purchase_agreements');
    }
};
