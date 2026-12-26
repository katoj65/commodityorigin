<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('negotiation_conversations')) {
            throw new RuntimeException('The negotiation conversation table must exist before its context can be generalized.');
        }

        Schema::table('negotiation_conversations', function (Blueprint $table): void {
            if (! Schema::hasColumn('negotiation_conversations', 'context_type')) {
                $table->string('context_type')->nullable();
            }
            if (! Schema::hasColumn('negotiation_conversations', 'context_id')) {
                $table->unsignedBigInteger('context_id')->nullable();
            }
            if (! Schema::hasColumn('negotiation_conversations', 'buyer_business_profile_id')) {
                $table->foreignId('buyer_business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            }
            if (! Schema::hasColumn('negotiation_conversations', 'seller_business_profile_id')) {
                $table->foreignId('seller_business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            }
            if (Schema::hasColumn('negotiation_conversations', 'market_id')) {
                $table->foreignId('market_id')->nullable()->change();
            }
            if (Schema::hasColumn('negotiation_conversations', 'lot_request_id')) {
                $table->foreignId('lot_request_id')->nullable()->change();
            }
        });

        // InnoDB may be using the composite unique index to support the
        // market_id foreign key. Give that FK its own leading-column index
        // before removing the uniqueness rule from the old draft schema.
        if (! Schema::hasIndex('negotiation_conversations', 'negotiation_market_id_ix')) {
            Schema::table('negotiation_conversations', function (Blueprint $table): void {
                $table->index('market_id', 'negotiation_market_id_ix');
            });
        }

        Schema::table('negotiation_conversations', function (Blueprint $table): void {
            $table->dropUnique('negotiation_market_buyer_uq');
            $table->unique(['context_type', 'context_id', 'buyer_user_id'], 'negotiation_context_buyer_uq');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('negotiation_conversations')) {
            return;
        }

        if (DB::table('negotiation_conversations')->whereNotNull('context_type')->orWhereNotNull('context_id')->exists()) {
            throw new RuntimeException('Cannot remove generalized conversation contexts while context-linked conversations exist. Preserve their history first.');
        }

        Schema::table('negotiation_conversations', function (Blueprint $table): void {
            $table->dropUnique('negotiation_context_buyer_uq');
            $table->dropForeign(['buyer_business_profile_id']);
            $table->dropForeign(['seller_business_profile_id']);
            $table->dropColumn(['buyer_business_profile_id', 'seller_business_profile_id', 'context_type', 'context_id']);
            $table->foreignId('market_id')->nullable(false)->change();
            $table->foreignId('lot_request_id')->nullable(false)->change();
            $table->unique(['market_id', 'buyer_user_id'], 'negotiation_market_buyer_uq');
        });

        if (Schema::hasIndex('negotiation_conversations', 'negotiation_market_id_ix')) {
            Schema::table('negotiation_conversations', function (Blueprint $table): void {
                $table->dropIndex('negotiation_market_id_ix');
            });
        }
    }
};
