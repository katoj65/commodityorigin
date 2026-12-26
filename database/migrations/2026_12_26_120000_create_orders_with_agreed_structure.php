<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORDER_COLUMNS = [
        'id', 'order_reference', 'buyer_id', 'seller_id', 'status', 'currency',
        'subtotal', 'delivery_cost', 'other_charges', 'total_amount', 'payment_status',
        'payment_terms', 'delivery_method', 'delivery_address', 'delivery_country',
        'delivery_contact', 'incoterm', 'expected_delivery_date', 'actual_delivery_date',
        'buyer_notes', 'seller_notes', 'confirmed_at', 'completed_at', 'cancelled_at',
        'created_at', 'updated_at',
    ];

    private const ORDER_ITEM_COLUMNS = [
        'id', 'order_id', 'market_id', 'lot_id', 'quantity', 'unit', 'unit_price',
        'price_basis', 'subtotal', 'created_at', 'updated_at',
    ];

    public function up(): void
    {
        $this->createOrdersTableWhenMissing();
        $this->ensureOrderItemsTable();
        $this->backfillVerifiableOrderItems();
        $this->removeUnlistedOrderColumns();
        $this->ensureOrderReferenceUnique();
        $this->ensureOrderItemForeignKeys();
    }

    /**
     * This schema intentionally removes legacy order fields. Their historical
     * values cannot be reconstructed by rollback, so restore from a verified
     * database backup if rollback is required.
     */
    public function down(): void
    {
        throw new RuntimeException(
            'The agreed orders schema replaces legacy columns and cannot be rolled back without restoring a verified database backup.'
        );
    }

    private function createOrdersTableWhenMissing(): void
    {
        if (Schema::hasTable('orders')) {
            $this->ensureOrderColumns();

            return;
        }

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_reference')->unique();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->string('currency', 3)->default('USD');
            $table->decimal('subtotal', 20, 4)->nullable();
            $table->decimal('delivery_cost', 20, 4)->nullable();
            $table->decimal('other_charges', 20, 4)->nullable();
            $table->decimal('total_amount', 20, 4)->default(0);
            $table->string('payment_status', 32)->nullable();
            $table->text('payment_terms')->nullable();
            $table->string('delivery_method', 120)->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('delivery_country', 120)->nullable();
            $table->string('delivery_contact', 255)->nullable();
            $table->string('incoterm', 32)->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->date('actual_delivery_date')->nullable();
            $table->text('buyer_notes')->nullable();
            $table->text('seller_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status'], 'orders_buyer_status_ix');
            $table->index(['seller_id', 'status'], 'orders_seller_status_ix');
            $table->index(['payment_status', 'status'], 'orders_payment_status_ix');
        });
    }

    private function ensureOrderColumns(): void
    {
        if (Schema::hasColumn('orders', 'order_number') && ! Schema::hasColumn('orders', 'order_reference')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->renameColumn('order_number', 'order_reference');
            });
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'order_reference')) {
                $table->string('order_reference')->nullable();
            }
            if (! Schema::hasColumn('orders', 'buyer_id')) {
                $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'seller_id')) {
                $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'status')) {
                $table->string('status', 32)->default('pending');
            }
            if (! Schema::hasColumn('orders', 'currency')) {
                $table->string('currency', 3)->default('USD');
            }
            if (! Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 20, 4)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_cost')) {
                $table->decimal('delivery_cost', 20, 4)->nullable();
            }
            if (! Schema::hasColumn('orders', 'other_charges')) {
                $table->decimal('other_charges', 20, 4)->nullable();
            }
            if (! Schema::hasColumn('orders', 'total_amount')) {
                $table->decimal('total_amount', 20, 4)->default(0);
            }
            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 32)->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_terms')) {
                $table->text('payment_terms')->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_method')) {
                $table->string('delivery_method', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_address')) {
                $table->text('delivery_address')->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_country')) {
                $table->string('delivery_country', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_contact')) {
                $table->string('delivery_contact', 255)->nullable();
            }
            if (! Schema::hasColumn('orders', 'incoterm')) {
                $table->string('incoterm', 32)->nullable();
            }
            if (! Schema::hasColumn('orders', 'expected_delivery_date')) {
                $table->date('expected_delivery_date')->nullable();
            }
            if (! Schema::hasColumn('orders', 'actual_delivery_date')) {
                $table->date('actual_delivery_date')->nullable();
            }
            if (! Schema::hasColumn('orders', 'buyer_notes')) {
                $table->text('buyer_notes')->nullable();
            }
            if (! Schema::hasColumn('orders', 'seller_notes')) {
                $table->text('seller_notes')->nullable();
            }
            if (! Schema::hasColumn('orders', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
        });

        if (Schema::hasColumn('orders', 'total_amount') && Schema::hasColumn('orders', 'subtotal')) {
            DB::table('orders')->whereNull('subtotal')->update(['subtotal' => DB::raw('total_amount')]);
        }
    }

    private function ensureOrderItemsTable(): void
    {
        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
                $table->foreignId('lot_id')->constrained('lots')->restrictOnDelete();
                $table->decimal('quantity', 12, 2);
                $table->string('unit', 16);
                $table->decimal('unit_price', 14, 4);
                $table->string('price_basis', 32)->nullable();
                $table->decimal('subtotal', 20, 4);
                $table->timestamps();
                $table->index(['order_id', 'id'], 'order_items_order_position_ix');
                $table->index(['market_id', 'lot_id'], 'order_items_market_lot_ix');
            });

            return;
        }

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'quantity')) $table->decimal('quantity', 12, 2)->default(0);
            if (! Schema::hasColumn('order_items', 'unit')) $table->string('unit', 16)->default('kg');
            if (! Schema::hasColumn('order_items', 'unit_price')) $table->decimal('unit_price', 14, 4)->default(0);
            if (! Schema::hasColumn('order_items', 'price_basis')) $table->string('price_basis', 32)->nullable();
            if (! Schema::hasColumn('order_items', 'subtotal')) $table->decimal('subtotal', 20, 4)->default(0);
            if (! Schema::hasColumn('order_items', 'created_at')) $table->timestamps();
        });

        $columnsToRemove = array_values(array_diff(Schema::getColumnListing('order_items'), self::ORDER_ITEM_COLUMNS));
        if ($columnsToRemove !== []) {
            foreach (Schema::getForeignKeys('order_items') as $foreignKey) {
                if (count(array_intersect($foreignKey['columns'], $columnsToRemove)) > 0) {
                    Schema::table('order_items', fn (Blueprint $table) => $table->dropForeign($foreignKey['columns']));
                }
            }
            foreach (Schema::getIndexes('order_items') as $index) {
                if (count(array_intersect($index['columns'], $columnsToRemove)) === 0) continue;
                Schema::table('order_items', fn (Blueprint $table) => $index['unique']
                    ? $table->dropUnique($index['name'])
                    : $table->dropIndex($index['name']));
            }
            Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn($columnsToRemove));
        }
    }

    private function backfillVerifiableOrderItems(): void
    {
        if (! Schema::hasColumn('orders', 'market_id') || ! Schema::hasColumn('orders', 'quantity') || ! Schema::hasColumn('orders', 'unit_price')) {
            return;
        }

        DB::table('orders')->orderBy('id')->chunkById(250, function ($orders): void {
            foreach ($orders as $order) {
                if (DB::table('order_items')->where('order_id', $order->id)->exists()) {
                    continue;
                }

                $marketId = $order->market_id ?? null;
                if (! $marketId && isset($order->lot_request_id) && Schema::hasTable('lot_requests') && Schema::hasColumn('lot_requests', 'market_id')) {
                    $marketId = DB::table('lot_requests')->where('id', $order->lot_request_id)->value('market_id');
                }
                if (! $marketId && isset($order->auction_id) && Schema::hasTable('auctions') && Schema::hasColumn('auctions', 'market_id')) {
                    $marketId = DB::table('auctions')->where('id', $order->auction_id)->value('market_id');
                }
                if (! $marketId) continue;

                $market = DB::table('markets')->where('id', $marketId)->first();
                $lotId = $market?->lot_id;
                $unit = $order->unit ?? $market?->unit;
                if (! $market || ! $lotId || ! $unit || ! DB::table('lots')->where('id', $lotId)->exists()) continue;

                $metadata = is_array($market->metadata ?? null)
                    ? $market->metadata
                    : json_decode((string) ($market->metadata ?? ''), true);
                $lineSubtotal = $order->total_amount ?? ((float) $order->quantity * (float) $order->unit_price);

                DB::table('order_items')->insert([
                    'order_id' => $order->id,
                    'market_id' => $market->id,
                    'lot_id' => $lotId,
                    'quantity' => $order->quantity,
                    'unit' => $unit,
                    'unit_price' => $order->unit_price,
                    'price_basis' => data_get($metadata, 'pricing_basis') ?: ($market->pricing_type ?? null),
                    'subtotal' => $lineSubtotal,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at,
                ]);
            }
        });
    }

    private function removeUnlistedOrderColumns(): void
    {
        $columnsToRemove = array_values(array_diff(Schema::getColumnListing('orders'), self::ORDER_COLUMNS));
        if ($columnsToRemove === []) return;

        foreach (Schema::getForeignKeys('orders') as $foreignKey) {
            if (count(array_intersect($foreignKey['columns'], $columnsToRemove)) > 0) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropForeign($foreignKey['columns']));
            }
        }

        foreach (Schema::getIndexes('orders') as $index) {
            if (count(array_intersect($index['columns'], $columnsToRemove)) === 0) continue;
            Schema::table('orders', fn (Blueprint $table) => $index['unique']
                ? $table->dropUnique($index['name'])
                : $table->dropIndex($index['name']));
        }

        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn($columnsToRemove));
    }

    private function ensureOrderReferenceUnique(): void
    {
        $unique = collect(Schema::getIndexes('orders'))
            ->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['order_reference']);

        if (! $unique) {
            if (DB::table('orders')->whereNull('order_reference')->exists()
                || DB::table('orders')->select('order_reference')->groupBy('order_reference')->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Order references must be populated and unique before the unique constraint can be added.');
            }
            Schema::table('orders', fn (Blueprint $table) => $table->unique('order_reference'));
        }
    }

    private function ensureOrderItemForeignKeys(): void
    {
        $foreignKeys = Schema::getForeignKeys('order_items');
        $hasOrderForeignKey = collect($foreignKeys)->contains(fn (array $foreignKey): bool =>
            $foreignKey['columns'] === ['order_id'] && $foreignKey['foreign_table'] === 'orders');

        if (! $hasOrderForeignKey) {
            Schema::table('order_items', fn (Blueprint $table) =>
                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete());
        }
    }
};
