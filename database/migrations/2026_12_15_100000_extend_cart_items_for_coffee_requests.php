<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->foreignId('physical_lot_id')->nullable()->after('cartable_type')->constrained('lots')->nullOnDelete();
            $table->foreignId('lot_request_id')->nullable()->after('physical_lot_id')->constrained('lot_requests')->nullOnDelete();
            $table->uuid('submission_token')->nullable()->unique()->after('lot_request_id');
            $table->uuid('add_submission_token')->nullable()->unique()->after('submission_token');
            $table->json('requirements')->nullable()->after('submission_token');
            $table->json('listing_snapshot')->nullable()->after('requirements');
            $table->string('unit', 16)->nullable()->after('requirements');
            $table->string('currency', 3)->nullable()->after('unit');
            $table->index(['user_id', 'status']);
        });

        DB::table('cart_items')
            ->where(function ($query): void {
                $query->where('cartable_type', App\Models\Market::class)
                    ->orWhere(function ($legacy): void {
                        $legacy->whereNull('cartable_type')->whereNotNull('market_id');
                    });
            })
            ->update([
                'physical_lot_id' => DB::raw('(SELECT markets.lot_id FROM markets WHERE markets.id = cart_items.cartable_id OR markets.id = cart_items.market_id LIMIT 1)'),
                'unit' => DB::raw('(SELECT markets.unit FROM markets WHERE markets.id = cart_items.cartable_id OR markets.id = cart_items.market_id LIMIT 1)'),
                'currency' => DB::raw('(SELECT markets.currency FROM markets WHERE markets.id = cart_items.cartable_id OR markets.id = cart_items.market_id LIMIT 1)'),
            ]);

        DB::table('cart_items')->where(function ($query): void {
            $query->where('cartable_type', App\Models\Market::class)
                ->orWhere(fn ($legacy) => $legacy->whereNull('cartable_type')->whereNotNull('market_id'));
        })->orderBy('id')->chunkById(300, function ($items): void {
            foreach ($items as $item) {
                $market = DB::table('markets')->where('id', $item->cartable_id ?: $item->market_id)->first();
                if (! $market) {
                    continue;
                }
                $lot = $market->lot_id ? DB::table('lots')->where('id', $market->lot_id)->first() : null;
                $metadata = $market->metadata ? json_decode($market->metadata, true) : [];
                DB::table('cart_items')->where('id', $item->id)->update([
                    'listing_snapshot' => json_encode([
                        'listing_id' => (int) $market->id,
                        'listing_reference' => $market->lot_code ?? ('Listing #'.$market->id),
                        'physical_lot_id' => $market->lot_id ? (int) $market->lot_id : null,
                        'physical_lot_reference' => $lot?->lot_number,
                        'coffee_type' => $metadata['type'] ?? null,
                        'grade' => $lot?->grade,
                        'origin' => $metadata['origin'] ?? $lot?->origin,
                        'processing_method' => $metadata['process'] ?? $lot?->process,
                        'seller_id' => $market->user_id ? (int) $market->user_id : null,
                        'unit_price' => $market->price_per_unit,
                        'currency' => $market->currency,
                    ], JSON_THROW_ON_ERROR),
                ]);
            }
        });

        // Market quantities are measured values (often fractional kg/MT).
        // SQLite's dynamic typing already stores decimals in the existing
        // integer-affinity column, while MySQL needs an explicit precision.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE cart_items MODIFY quantity DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 1');
        }
    }

    public function down(): void
    {
        if (DB::table('cart_items')->whereNotNull('lot_request_id')->orWhereNotNull('requirements')->orWhereNotNull('listing_snapshot')->exists()) {
            throw new RuntimeException('Cannot safely roll back cart purchase requirements while they are linked to submitted or prepared coffee requests.');
        }

        if (DB::getDriverName() === 'mysql') {
            if (DB::table('cart_items')->whereRaw('quantity <> FLOOR(quantity)')->exists()) {
                throw new RuntimeException('Cannot safely restore integer cart quantities while fractional quantities exist.');
            }
            DB::statement('ALTER TABLE cart_items MODIFY quantity INT UNSIGNED NOT NULL DEFAULT 1');
        }

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status']);
            $table->dropUnique(['add_submission_token']);
            $table->dropUnique(['submission_token']);
            $table->dropConstrainedForeignId('lot_request_id');
            $table->dropConstrainedForeignId('physical_lot_id');
            $table->dropColumn(['submission_token', 'add_submission_token', 'requirements', 'listing_snapshot', 'unit', 'currency']);
        });
    }
};
