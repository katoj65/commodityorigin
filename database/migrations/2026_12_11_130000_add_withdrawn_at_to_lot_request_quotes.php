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
            $table->timestamp('withdrawn_at')->nullable()->after('status');
            $table->index(['lot_request_id', 'status'], 'lr_quote_request_status_ix');
        });

        // Backfill only from an actual recorded withdrawal event. Historical
        // withdrawals without such an event remain null rather than receiving
        // an invented timestamp.
        DB::table('lot_request_quotes')
            ->where('status', 'withdrawn')
            ->whereNull('withdrawn_at')
            ->orderBy('id')
            ->chunkById(500, function ($quotes): void {
                foreach ($quotes as $quote) {
                    $withdrawnAt = DB::table('lot_request_activities')
                        ->where('lot_request_quote_id', $quote->id)
                        ->where('event_type', 'quotation_withdrawn')
                        ->max('created_at');

                    if ($withdrawnAt !== null) {
                        DB::table('lot_request_quotes')->where('id', $quote->id)->update(['withdrawn_at' => $withdrawnAt]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('lot_request_quotes', function (Blueprint $table): void {
            $table->dropIndex('lr_quote_request_status_ix');
            $table->dropColumn('withdrawn_at');
        });
    }
};
