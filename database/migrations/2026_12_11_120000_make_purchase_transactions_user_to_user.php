<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lot_request_quotes', function (Blueprint $table): void {
            // Keep existing business references and constraints for historical
            // quotations; new direct quotations leave this nullable.
            $table->unsignedBigInteger('business_profile_id')->nullable()->change();
            $table->index(['lot_request_id', 'seller_user_id'], 'lr_quote_request_seller_ix');
        });

        Schema::table('lot_request_participations', function (Blueprint $table): void {
            $table->unsignedBigInteger('business_profile_id')->nullable()->change();
            $table->foreignId('seller_user_id')->nullable()->after('business_profile_id')->constrained('users')->nullOnDelete();
            $table->unique(['lot_request_id', 'seller_user_id'], 'lr_participation_request_seller_uq');
        });

        Schema::table('purchase_agreement_signatures', function (Blueprint $table): void {
            // signer_user_id remains the authoritative signer identity.
            $table->unsignedBigInteger('business_profile_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('lot_request_quotes')->whereNull('business_profile_id')->exists()
            || DB::table('lot_request_participations')->whereNotNull('seller_user_id')->exists()
            || DB::table('purchase_agreement_signatures')->whereNull('business_profile_id')->exists()) {
            throw new RuntimeException('Cannot restore mandatory business links while direct user-to-user transaction records exist.');
        }

        Schema::table('purchase_agreement_signatures', function (Blueprint $table): void {
            $table->unsignedBigInteger('business_profile_id')->nullable(false)->change();
        });

        Schema::table('lot_request_participations', function (Blueprint $table): void {
            $table->dropUnique('lr_participation_request_seller_uq');
            $table->dropConstrainedForeignId('seller_user_id');
            $table->unsignedBigInteger('business_profile_id')->nullable(false)->change();
        });

        Schema::table('lot_request_quotes', function (Blueprint $table): void {
            $table->dropIndex('lr_quote_request_seller_ix');
            $table->unsignedBigInteger('business_profile_id')->nullable(false)->change();
        });
    }
};
