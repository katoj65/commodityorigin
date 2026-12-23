<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'trade_role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('trade_role', 32)->nullable()->after('role')->index();
            });
        }

        if (Schema::hasTable('user_roles')) {
            $assignments = DB::table('user_roles')
                ->where('is_active', true)
                ->whereIn('role', ['buyer', 'seller', 'buyer_seller', 'farmer', 'exporter'])
                ->get(['user_id', 'role'])
                ->groupBy('user_id');

            foreach ($assignments as $userId => $rows) {
                $roles = $rows->pluck('role')->unique();
                $hasSellerCapability = $roles->contains('seller')
                    || $roles->contains('farmer')
                    || $roles->contains('exporter');
                $tradeRole = $roles->contains('buyer_seller')
                    || ($roles->contains('buyer') && $hasSellerCapability)
                    ? 'buyer_seller'
                    : ($roles->contains('buyer') ? 'buyer' : 'seller');

                DB::table('users')
                    ->where('id', $userId)
                    ->whereNull('trade_role')
                    ->update(['trade_role' => $tradeRole]);
            }
        }

        // Preserve legacy account capabilities for users who had not yet
        // received an active user_roles assignment.
        DB::table('users')
            ->whereNull('trade_role')
            ->whereIn('role', ['buyer', 'seller', 'buyer_seller', 'farmer', 'exporter'])
            ->update([
                'trade_role' => DB::raw("CASE WHEN role = 'buyer' THEN 'buyer' WHEN role = 'buyer_seller' THEN 'buyer_seller' ELSE 'seller' END"),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'trade_role')) {
            return;
        }

        if (DB::table('users')->whereNotNull('trade_role')->exists()) {
            throw new \RuntimeException('Cannot remove users.trade_role while trading role selections exist. Preserve or migrate these values before rollback.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['trade_role']);
            $table->dropColumn('trade_role');
        });
    }
};
