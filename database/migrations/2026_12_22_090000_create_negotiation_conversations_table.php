<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negotiation_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->foreignId('lot_request_id')->unique()->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('open');
            $table->timestamp('buyer_last_read_at')->nullable();
            $table->timestamp('seller_last_read_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['market_id', 'buyer_user_id'], 'negotiation_market_buyer_uq');
            $table->index(['seller_user_id', 'status', 'last_message_at'], 'negotiation_seller_status_ix');
        });

        Schema::table('chats', function (Blueprint $table): void {
            $table->foreignId('negotiation_conversation_id')
                ->nullable()
                ->after('agent_id')
                ->constrained('negotiation_conversations')
                ->cascadeOnDelete();
            $table->index(['negotiation_conversation_id', 'created_at'], 'chats_negotiation_created_ix');
            $table->foreignId('proposal_quote_id')->nullable()->after('negotiation_conversation_id')
                ->constrained('lot_request_quotes')->nullOnDelete();
            $table->index('proposal_quote_id', 'chats_proposal_quote_ix');
        });

        Schema::table('lot_request_quote_versions', function (Blueprint $table): void {
            $table->foreignId('chat_message_id')->nullable()->after('submitted_by_user_id')
                ->constrained('chats')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('negotiation_conversations')
            && DB::table('negotiation_conversations')->exists()) {
            throw new RuntimeException('Cannot remove negotiation conversations while conversation records exist. Preserve the conversation history before rolling back.');
        }

        if (Schema::hasTable('lot_request_quote_versions')
            && DB::table('lot_request_quote_versions')->whereNotNull('chat_message_id')->exists()) {
            throw new RuntimeException('Cannot remove proposal message links while proposal history exists. Preserve the linked history before rolling back.');
        }

        if (Schema::hasTable('lot_request_quote_versions') && Schema::hasColumn('lot_request_quote_versions', 'chat_message_id')) {
            Schema::table('lot_request_quote_versions', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('chat_message_id');
            });
        }

        if (Schema::hasTable('chats') && Schema::hasColumn('chats', 'negotiation_conversation_id')) {
            if (DB::table('chats')->whereNotNull('negotiation_conversation_id')->exists()) {
                throw new RuntimeException('Cannot remove negotiation chat links while conversation messages exist. Preserve the linked history before rolling back.');
            }

            Schema::table('chats', function (Blueprint $table): void {
                $table->dropForeign(['negotiation_conversation_id']);
                $table->dropIndex('chats_negotiation_created_ix');
                $table->dropForeign(['proposal_quote_id']);
                $table->dropIndex('chats_proposal_quote_ix');
                $table->dropColumn('negotiation_conversation_id');
                $table->dropColumn('proposal_quote_id');
            });
        }

        Schema::dropIfExists('negotiation_conversations');
    }
};
