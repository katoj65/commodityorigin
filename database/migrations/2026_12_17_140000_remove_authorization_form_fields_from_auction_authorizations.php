<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('auction_authorizations')) {
            return;
        }

        if (Schema::hasColumn('auction_authorizations', 'seller_user_id')) {
            Schema::table('auction_authorizations', function (Blueprint $table): void {
                $table->dropForeign(['seller_user_id']);
            });
        }

        $columns = array_values(array_filter([
            'seller_user_id',
            'authorization_reference',
            'document_path',
            'authorization_expires_at',
        ], fn (string $column): bool => Schema::hasColumn('auction_authorizations', $column)));

        if ($columns !== []) {
            Schema::table('auction_authorizations', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('auction_authorizations')) {
            return;
        }

        Schema::table('auction_authorizations', function (Blueprint $table): void {
            if (! Schema::hasColumn('auction_authorizations', 'seller_user_id')) {
                $table->foreignId('seller_user_id')->nullable()->after('owner_user_id')->constrained('users')->restrictOnDelete();
            }
            if (! Schema::hasColumn('auction_authorizations', 'authorization_reference')) {
                $table->string('authorization_reference', 160)->nullable();
            }
            if (! Schema::hasColumn('auction_authorizations', 'document_path')) {
                $table->string('document_path')->nullable();
            }
            if (! Schema::hasColumn('auction_authorizations', 'authorization_expires_at')) {
                $table->date('authorization_expires_at')->nullable();
            }
        });

        // The auction's authoritative seller reference remains on auctions.
        // Restore the redundant authorization seller link from that source.
        if (Schema::hasColumn('auctions', 'seller_user_id')) {
            DB::table('auction_authorizations')
                ->join('auctions', 'auctions.id', '=', 'auction_authorizations.auction_id')
                ->whereNull('auction_authorizations.seller_user_id')
                ->update(['auction_authorizations.seller_user_id' => DB::raw('auctions.seller_user_id')]);
        }
    }
};
