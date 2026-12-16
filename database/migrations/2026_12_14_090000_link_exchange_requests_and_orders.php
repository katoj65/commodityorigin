<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->foreignId('market_id')->nullable()->after('business_profile_id')->constrained('markets')->restrictOnDelete();
            $table->index(['market_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('market_id')->nullable()->after('seller_id')->constrained('markets')->restrictOnDelete();
            $table->foreignId('lot_request_id')->nullable()->after('market_id')->constrained('lot_requests')->nullOnDelete();
            $table->foreignId('purchase_agreement_id')->nullable()->after('lot_request_id')->constrained('purchase_agreements')->restrictOnDelete();
            $table->timestamp('stock_released_at')->nullable()->after('purchase_agreement_id');
            $table->string('unit', 16)->nullable()->after('quantity');
            $table->unique('purchase_agreement_id');
            $table->index(['type', 'buyer_id', 'status'], 'orders_cex_buyer_status_ix');
            $table->index(['type', 'seller_id', 'status'], 'orders_cex_seller_status_ix');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders MODIFY unit_price DECIMAL(14,4) NOT NULL');
            DB::statement('ALTER TABLE orders MODIFY total_amount DECIMAL(20,4) NOT NULL');
        } else {
            Schema::table('orders', function (Blueprint $table): void {
                $table->decimal('unit_price', 14, 4)->change();
                $table->decimal('total_amount', 20, 4)->change();
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY type ENUM('request', 'offer', 'coffee_exchange_trade') NOT NULL DEFAULT 'request'");
        }

        Schema::create('order_shipment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('reported_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('carrier', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->string('tracking_url', 2048)->nullable();
            $table->string('status', 32);
            $table->string('location', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('event_at');
            $table->timestamps();
            $table->index(['order_id', 'event_at']);
        });

        Schema::table('order_inspections', function (Blueprint $table): void {
            $table->string('result', 16)->nullable()->after('status');
            $table->text('findings')->nullable()->after('result');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('lot_requests', 'market_id') && DB::table('lot_requests')->whereNotNull('market_id')->exists()) {
            throw new RuntimeException('Cannot roll back while listing-specific enquiries exist; their listing references would be lost.');
        }
        if (Schema::hasColumn('orders', 'type') && DB::table('orders')->where('type', 'coffee_exchange_trade')->exists()) {
            throw new RuntimeException('Cannot roll back while Coffee Exchange trades exist; their transaction links would be lost.');
        }
        if (Schema::hasTable('order_shipment_events') && DB::table('order_shipment_events')->exists()) {
            throw new RuntimeException('Cannot roll back while shipment events exist.');
        }
        if (Schema::hasTable('order_inspections')
            && ((Schema::hasColumn('order_inspections', 'result') && DB::table('order_inspections')->whereNotNull('result')->exists())
                || (Schema::hasColumn('order_inspections', 'findings') && DB::table('order_inspections')->whereNotNull('findings')->exists()))) {
            throw new RuntimeException('Cannot roll back while quality inspection findings exist.');
        }
        if (Schema::hasTable('orders')
            && ((Schema::hasColumn('orders', 'unit_price') && DB::table('orders')->whereRaw('unit_price <> ROUND(unit_price, 2)')->exists())
                || (Schema::hasColumn('orders', 'total_amount') && DB::table('orders')->whereRaw('total_amount <> ROUND(total_amount, 2)')->exists()))) {
            throw new RuntimeException('Cannot roll back while order amounts require the Coffee Exchange precision.');
        }

        if (Schema::hasTable('order_inspections')) {
            $inspectionColumns = array_values(array_filter(['findings', 'result'], fn (string $column): bool => Schema::hasColumn('order_inspections', $column)));
            if ($inspectionColumns !== []) {
                Schema::table('order_inspections', function (Blueprint $table) use ($inspectionColumns): void {
                    $table->dropColumn($inspectionColumns);
                });
            }
        }
        Schema::dropIfExists('order_shipment_events');

        if (Schema::hasTable('orders')) {
            $orderColumns = ['market_id', 'lot_request_id', 'purchase_agreement_id'];
            $foreignKeys = collect(Schema::getForeignKeys('orders'))
                ->filter(fn (array $foreignKey): bool => count(array_intersect($foreignKey['columns'], $orderColumns)) > 0)
                ->pluck('name')
                ->all();
            foreach ($foreignKeys as $foreignKey) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropForeign($foreignKey));
            }

            if (Schema::hasIndex('orders', 'orders_purchase_agreement_id_unique')) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropUnique('orders_purchase_agreement_id_unique'));
            }
            foreach (['orders_cex_buyer_status_ix', 'orders_cex_seller_status_ix'] as $index) {
                if (Schema::hasIndex('orders', $index)) {
                    Schema::table('orders', fn (Blueprint $table) => $table->dropIndex($index));
                }
            }

            $columnsToDrop = array_values(array_filter(
                [...$orderColumns, 'stock_released_at', 'unit'],
                fn (string $column): bool => Schema::hasColumn('orders', $column),
            ));
            if ($columnsToDrop !== []) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropColumn($columnsToDrop));
            }
        }

        if (Schema::hasTable('orders')) {
            if (DB::getDriverName() === 'mysql') {
                if (Schema::hasColumn('orders', 'type')) {
                    DB::statement("ALTER TABLE orders MODIFY type ENUM('request', 'offer') NOT NULL DEFAULT 'request'");
                }
                if (Schema::hasColumn('orders', 'unit_price')) {
                    DB::statement('ALTER TABLE orders MODIFY unit_price DECIMAL(12,2) NOT NULL');
                }
                if (Schema::hasColumn('orders', 'total_amount')) {
                    DB::statement('ALTER TABLE orders MODIFY total_amount DECIMAL(14,2) NOT NULL');
                }
            } else {
                Schema::table('orders', function (Blueprint $table): void {
                    if (Schema::hasColumn('orders', 'unit_price')) {
                        $table->decimal('unit_price', 12, 2)->change();
                    }
                    if (Schema::hasColumn('orders', 'total_amount')) {
                        $table->decimal('total_amount', 14, 2)->change();
                    }
                });
            }
        }

        if (Schema::hasColumn('lot_requests', 'market_id')) {
            $foreignKeys = collect(Schema::getForeignKeys('lot_requests'))
                ->filter(fn (array $foreignKey): bool => in_array('market_id', $foreignKey['columns'], true))
                ->pluck('name')
                ->all();
            foreach ($foreignKeys as $foreignKey) {
                Schema::table('lot_requests', fn (Blueprint $table) => $table->dropForeign($foreignKey));
            }
            if (Schema::hasIndex('lot_requests', ['market_id', 'status'])) {
                Schema::table('lot_requests', fn (Blueprint $table) => $table->dropIndex(['market_id', 'status']));
            }
            Schema::table('lot_requests', fn (Blueprint $table) => $table->dropColumn('market_id'));
        }
    }
};
