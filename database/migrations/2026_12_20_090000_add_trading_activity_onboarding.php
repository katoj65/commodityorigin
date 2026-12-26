<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'profile_type')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('profile_type')->nullable();
            });
        }

        DB::table('users')
            ->whereNull('profile_type')
            ->whereIn('role', ['personal', 'business'])
            ->update(['profile_type' => DB::raw('role')]);

        if (Schema::hasTable('business_profiles')) {
            DB::table('users')
                ->whereNull('profile_type')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('business_profiles')
                        ->whereColumn('business_profiles.user_id', 'users.id');
                })
                ->update(['profile_type' => 'business']);
        }

        if (! Schema::hasColumn('user_profiles', 'trading_preferences')) {
            Schema::table('user_profiles', function (Blueprint $table): void {
                $table->json('trading_preferences')->nullable();
            });
        }

        $now = now();
        $roles = [
            ['slug' => 'buyer', 'name' => 'Buyer', 'description' => 'Discover coffee, submit sourcing requests, negotiate quotations, and manage purchases.', 'sort_order' => 3],
            ['slug' => 'seller', 'name' => 'Seller', 'description' => 'Register coffee, manage available inventory, publish offers, and connect with buyers.', 'sort_order' => 4],
            ['slug' => 'buyer_seller', 'name' => 'Buyer and Seller', 'description' => 'Participate in both sides of coffee trading with one Bean Origin account.', 'sort_order' => 5],
            ['slug' => 'admin', 'name' => 'Admin', 'description' => 'Administrative account for system setup, support, and oversight.', 'sort_order' => 13],
        ];

        foreach ($roles as $role) {
            $attributes = [...$role, 'is_active' => true, 'updated_at' => $now];
            $existing = DB::table('roles_metadata')->where('slug', $role['slug'])->exists();

            if ($existing) {
                DB::table('roles_metadata')->where('slug', $role['slug'])->update($attributes);
            } else {
                DB::table('roles_metadata')->insert([...$attributes, 'created_at' => $now]);
            }
        }

        // Backfill the current legacy role into the trading-role relation.
        // Farmer and exporter accounts already perform seller-side work;
        // their existing users.role value remains untouched for system access.
        $legacyTradingRoles = [
            'buyer' => 'buyer',
            'seller' => 'seller',
            'buyer_seller' => 'buyer_seller',
            'farmer' => 'seller',
            'exporter' => 'seller',
        ];

        DB::table('users')
            ->whereIn('role', array_keys($legacyTradingRoles))
            ->select(['id', 'role'])
            ->orderBy('id')
            ->each(function (object $user) use ($legacyTradingRoles): void {
                $tradingRole = $legacyTradingRoles[$user->role];

                DB::table('user_roles')
                    ->where('user_id', $user->id)
                    ->whereIn('role', ['buyer', 'seller', 'buyer_seller'])
                    ->update(['is_active' => false, 'updated_at' => now()]);

                $assignment = DB::table('user_roles')
                    ->where('user_id', $user->id)
                    ->where('role', $tradingRole)
                    ->exists();

                if ($assignment) {
                    DB::table('user_roles')
                        ->where('user_id', $user->id)
                        ->where('role', $tradingRole)
                        ->update(['is_active' => true, 'updated_at' => now()]);
                } else {
                    DB::table('user_roles')->insert([
                        'user_id' => $user->id,
                        'role' => $tradingRole,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'profile_type')
            && DB::table('users')->whereNotNull('profile_type')->exists()) {
            throw new \RuntimeException('Cannot roll back profile type data while users have a saved profile type.');
        }

        if (Schema::hasColumn('user_profiles', 'trading_preferences')
            && DB::table('user_profiles')->whereNotNull('trading_preferences')->exists()) {
            throw new \RuntimeException('Cannot roll back trading preferences while profile preference data exists.');
        }

        if (Schema::hasColumn('user_profiles', 'trading_preferences')) {
            Schema::table('user_profiles', function (Blueprint $table): void {
                $table->dropColumn('trading_preferences');
            });
        }

        if (Schema::hasColumn('users', 'profile_type')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('profile_type');
            });
        }

        foreach (['seller', 'buyer_seller'] as $slug) {
            $isAssigned = DB::table('user_roles')->where('role', $slug)->exists()
                || DB::table('users')->where('role', $slug)->exists();

            if (! $isAssigned) {
                DB::table('roles_metadata')->where('slug', $slug)->delete();
            }
        }
    }
};
