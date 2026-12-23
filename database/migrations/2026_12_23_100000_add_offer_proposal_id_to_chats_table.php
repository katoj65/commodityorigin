<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chats') || Schema::hasColumn('chats', 'offer_proposal_id')) {
            return;
        }

        Schema::table('chats', function (Blueprint $table): void {
            $table->foreignId('offer_proposal_id')->nullable()->after('proposal_quote_id')
                ->constrained('offer_proposals')->restrictOnDelete();
            $table->index('offer_proposal_id', 'chats_offer_proposal_ix');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('offer_proposals') && DB::table('offer_proposals')->exists()) {
            throw new RuntimeException('Cannot remove the chat proposal link while proposal history exists. Preserve the commercial history before rolling back.');
        }

        if (! Schema::hasTable('chats') || ! Schema::hasColumn('chats', 'offer_proposal_id')) {
            return;
        }

        Schema::table('chats', function (Blueprint $table): void {
            $table->dropForeign(['offer_proposal_id']);
            $table->dropIndex('chats_offer_proposal_ix');
            $table->dropColumn('offer_proposal_id');
        });
    }
};
