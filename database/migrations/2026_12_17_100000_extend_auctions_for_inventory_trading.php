<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // lot_code was unique on the legacy table, which prevented a lot
        // from being auctioned again after an unsuccessful or cancelled run.
        Schema::table('auctions', function (Blueprint $table): void {
            $table->dropUnique('auctions_lot_code_unique');
        });

        Schema::table('auctions', function (Blueprint $table): void {
            $table->string('auction_reference', 40)->nullable()->unique();
            $table->foreignId('market_id')->nullable()->constrained('markets')->restrictOnDelete();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_status', 24)->default('pending');
            $table->decimal('reserve_price', 14, 4)->nullable();
            $table->decimal('bid_increment', 14, 4)->default(0.01);
            $table->string('currency', 3)->default('USD');
            $table->string('unit', 16)->default('kg');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->string('eligibility_type', 24)->default('verified_buyers');
            $table->string('bid_visibility', 24)->default('open');
            $table->boolean('reserve_visible')->default(false);
            $table->unsignedSmallInteger('extension_threshold_minutes')->default(0);
            $table->unsignedSmallInteger('extension_minutes')->default(0);
            $table->unsignedSmallInteger('max_extensions')->default(0);
            $table->unsignedSmallInteger('extension_count')->default(0);
            $table->string('selling_basis', 24)->nullable();
            $table->string('delivery_location')->nullable();
            $table->string('delivery_timeframe')->nullable();
            $table->text('logistics_conditions')->nullable();
            $table->text('inspection_requirements')->nullable();
            $table->text('payment_terms')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('awarded_at')->nullable();
            $table->decimal('awarded_price', 14, 4)->nullable();
            $table->decimal('awarded_quantity', 12, 2)->nullable();
            $table->timestamp('reservation_released_at')->nullable();
            $table->timestamp('reservation_committed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('outcome_reason')->nullable();
            $table->index(['status', 'opens_at', 'closes_at'], 'auctions_lifecycle_ix');
            $table->index(['owner_user_id', 'status'], 'auctions_owner_status_ix');
            $table->index(['seller_user_id', 'status'], 'auctions_seller_status_ix');
        });

        Schema::table('bids', function (Blueprint $table): void {
            $table->foreignId('auction_id')->nullable()->constrained('auctions')->restrictOnDelete();
            $table->string('bid_reference', 40)->nullable()->unique();
            $table->string('currency', 3)->nullable();
            $table->string('unit', 16)->default('kg');
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->json('validation_result')->nullable();
            $table->index(['auction_id', 'status', 'bid_amount'], 'bids_auction_status_amount_ix');
        });

        // Legacy bid foreign keys cascade-delete bid records with their lot
        // or account. Submitted auction bids are audit history, so add
        // restrictive constraints before removing the cascading ones.
        Schema::table('bids', function (Blueprint $table): void {
            $table->foreign('lot_id', 'bids_lot_history_fk')->references('id')->on('lots')->restrictOnDelete();
            $table->foreign('user_id', 'bids_user_history_fk')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('bids', function (Blueprint $table): void {
            $table->dropForeign(['lot_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('auction_id')->nullable()->unique()->constrained('auctions')->restrictOnDelete();
        });

        Schema::create('auction_authorizations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auction_id')->unique()->constrained('auctions')->restrictOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->restrictOnDelete();
            $table->string('relationship', 120);
            $table->string('authorization_type', 80);
            $table->string('authorization_reference', 160)->nullable();
            $table->string('document_path')->nullable();
            $table->date('authorization_expires_at')->nullable();
            $table->string('verification_status', 24)->default('pending');
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['verification_status', 'updated_at'], 'auction_auth_status_updated_ix');
        });

        Schema::create('auction_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auction_id')->constrained('auctions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('invited_at')->nullable();
            $table->timestamps();
            $table->unique(['auction_id', 'user_id'], 'auction_participant_unique');
        });

        Schema::create('auction_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auction_id')->constrained('auctions')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 48);
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['auction_id', 'created_at'], 'auction_events_timeline_ix');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('auctions') && Schema::hasColumn('auctions', 'auction_reference')
            && DB::table('auctions')->whereNotNull('auction_reference')->exists()) {
            throw new RuntimeException('Cannot roll back auction management while managed auction records exist. Export and migrate their history first.');
        }
        if (Schema::hasTable('bids') && Schema::hasColumn('bids', 'auction_id')
            && DB::table('bids')->whereNotNull('auction_id')->exists()) {
            throw new RuntimeException('Cannot roll back auction management while auction bids exist.');
        }
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'auction_id')
            && DB::table('orders')->whereNotNull('auction_id')->exists()) {
            throw new RuntimeException('Cannot roll back auction management while auction trade orders exist.');
        }
        if (Schema::hasTable('auction_events') && DB::table('auction_events')->exists()) {
            throw new RuntimeException('Cannot roll back auction management while auction audit history exists.');
        }

        if (Schema::hasTable('auctions') && DB::table('auctions')->select('lot_code')->groupBy('lot_code')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Cannot restore the legacy unique lot-code constraint because duplicate auction history exists.');
        }

        Schema::dropIfExists('auction_events');
        Schema::dropIfExists('auction_participants');
        Schema::dropIfExists('auction_authorizations');

        if (Schema::hasColumn('orders', 'auction_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropForeign(['auction_id']);
                $table->dropUnique(['auction_id']);
                $table->dropColumn('auction_id');
            });
        }
        if (Schema::hasColumn('bids', 'auction_id')) {
            Schema::table('bids', function (Blueprint $table): void {
                $table->dropForeign(['auction_id']);
                $table->dropIndex('bids_auction_status_amount_ix');
                $table->dropUnique(['bid_reference']);
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn(['auction_id', 'bid_reference', 'currency', 'unit', 'idempotency_key', 'validation_result']);
            });
        }
        if (Schema::hasTable('bids')) {
            $driver = DB::connection()->getDriverName();
            Schema::table('bids', function (Blueprint $table): void {
                $table->foreign('lot_id', 'bids_lot_id_foreign')->references('id')->on('lots')->cascadeOnDelete();
                $table->foreign('user_id', 'bids_user_id_foreign')->references('id')->on('users')->cascadeOnDelete();
            });
            Schema::table('bids', function (Blueprint $table) use ($driver): void {
                if ($driver === 'sqlite') {
                    $table->dropForeign(['lot_id']);
                    $table->dropForeign(['user_id']);
                } else {
                    $table->dropForeign('bids_lot_history_fk');
                    $table->dropForeign('bids_user_history_fk');
                }
            });
        }
        if (Schema::hasColumn('auctions', 'auction_reference')) {
            Schema::table('auctions', function (Blueprint $table): void {
                // The composite owner/seller indexes also support their
                // foreign keys on MySQL. Remove those constraints first.
                $table->dropForeign(['owner_user_id']);
                $table->dropForeign(['seller_user_id']);
                $table->dropIndex('auctions_lifecycle_ix');
                $table->dropIndex('auctions_owner_status_ix');
                $table->dropIndex('auctions_seller_status_ix');
                $table->dropUnique(['auction_reference']);
                foreach (['market_id', 'winner_user_id', 'created_by_user_id', 'verified_by_user_id'] as $column) {
                    $table->dropConstrainedForeignId($column);
                }
                $table->dropColumn(['owner_user_id', 'seller_user_id']);
                $table->dropColumn([
                    'auction_reference', 'verification_status', 'reserve_price', 'bid_increment', 'currency', 'unit', 'awarded_price', 'awarded_quantity',
                    'opens_at', 'closes_at', 'timezone', 'eligibility_type', 'bid_visibility', 'reserve_visible',
                    'extension_threshold_minutes', 'extension_minutes', 'max_extensions', 'extension_count',
                    'selling_basis', 'delivery_location', 'delivery_timeframe', 'logistics_conditions',
                    'inspection_requirements', 'payment_terms', 'verified_at', 'published_at', 'closed_at', 'awarded_at',
                    'reservation_released_at', 'reservation_committed_at', 'cancelled_at', 'outcome_reason',
                ]);
            });
        }

        if (Schema::hasTable('auctions') && ! Schema::hasIndex('auctions', 'auctions_lot_code_unique')) {
            Schema::table('auctions', function (Blueprint $table): void {
                $table->unique('lot_code', 'auctions_lot_code_unique');
            });
        }
    }
};
