<?php

namespace Database\Seeders;

use App\Models\Lot;
use App\Models\User;
use App\Services\LotService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoMarketListingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo market listings can only be seeded in the local environment.');
        }

        DB::transaction(function (): void {
            $seller = User::query()->firstOrCreate(
                ['email' => 'demo-seller@beanorigin.local'],
                [
                    'first_name' => 'Bean Origin Demo',
                    'last_name' => 'Seller',
                    'role' => 'exporter',
                    'trade_role' => 'seller',
                    'password' => Hash::make(Str::random(48)),
                ],
            );

            $lotService = app(LotService::class);

            for ($index = 1; $index <= 10; $index++) {
                $lotNumber = sprintf('DEMO-ROBUSTA-%02d', $index);
                $lot = Lot::query()->firstOrCreate(
                    ['lot_number' => $lotNumber],
                    [
                        'user_id' => $seller->id,
                        'lot_name' => sprintf('[DEMO] Uganda Robusta Lot %02d', $index),
                        'process' => $index % 2 === 0 ? 'Washed' : 'Natural',
                        'grade' => 'Demo Grade',
                        'variety' => 'Robusta',
                        'origin' => 'Uganda',
                        'region' => 'Demo Corridor',
                        'quantity_bags' => 400,
                        'bag_weight_kg' => 50,
                        'net_weight_kg' => 20000,
                        'status' => 'listing_ready',
                        'notes' => 'Synthetic local demo inventory. Not a real commercial lot.',
                    ],
                );

                $lotService->publish($lot, $seller, [
                    'title' => sprintf('[DEMO] Uganda Robusta Lot %02d', $index),
                    'description' => 'Synthetic local demo listing. Not a real commercial offer.',
                    'quantity' => 20000,
                    'available_quantity' => 20000,
                    'reserved_quantity' => 0,
                    'unit' => 'kg',
                    'currency' => 'USD',
                    'price_per_unit' => 4.00 + ($index / 10),
                    'pricing_type' => 'fixed',
                    'is_public' => true,
                    'metadata' => ['demo_data' => true],
                ]);
            }
        }, 3);
    }
}
