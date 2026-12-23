<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('proposal_number', 40)->unique();
            $table->uuid('submission_token')->unique();
            $table->foreignId('offer_id')->constrained('offers')->restrictOnDelete();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->foreignId('negotiation_conversation_id')->nullable()
                ->constrained('negotiation_conversations')->nullOnDelete();
            $table->foreignId('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 12);
            $table->decimal('proposed_price', 14, 4);
            $table->char('currency', 3);
            $table->string('destination', 160);
            $table->date('preferred_delivery_date');
            $table->string('incoterm', 40)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['offer_id', 'buyer_user_id', 'submitted_at'], 'offer_proposals_offer_buyer_submitted_ix');
            $table->index(['seller_user_id', 'status', 'submitted_at'], 'offer_proposals_seller_status_submitted_ix');
            $table->index(['negotiation_conversation_id', 'submitted_at'], 'offer_proposals_conversation_submitted_ix');
        });

        Schema::table('chats', function (Blueprint $table): void {
            $table->foreignId('offer_proposal_id')->nullable()->after('proposal_quote_id')
                ->constrained('offer_proposals')->restrictOnDelete();
            $table->index('offer_proposal_id', 'chats_offer_proposal_ix');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('offer_proposals') && DB::table('offer_proposals')->exists()) {
            throw new RuntimeException('Cannot remove offer proposals while proposal history exists. Preserve the commercial history before rolling back.');
        }

        if (Schema::hasTable('chats') && Schema::hasColumn('chats', 'offer_proposal_id')) {
            Schema::table('chats', function (Blueprint $table): void {
                $table->dropForeign(['offer_proposal_id']);
                $table->dropIndex('chats_offer_proposal_ix');
                $table->dropColumn('offer_proposal_id');
            });
        }

        Schema::dropIfExists('offer_proposals');
    }
};
