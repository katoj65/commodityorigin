<?php

namespace Database\Seeders;

use App\Models\CoffeeGrowingRegion;
use App\Models\Lot;
use App\Models\ShippingConsignment;
use App\Models\ShippingPort;
use Illuminate\Database\Seeder;

class ShippingConsignmentSeeder extends Seeder
{
    /**
     * Register every lot currently marked "ready" as a shipping
     * consignment staged for export — the starting data for the Logistics
     * corridor views. Each consignment is matched to its own lot's real
     * owner (lot.user_id) and real CoffeeGrowingRegion/ShippingPort rows,
     * not invented IDs — same convention as PortCongestionStatusSeeder's
     * lookup-by-code pattern. A row is skipped silently if its lot isn't
     * 'ready' or a referenced port/region isn't seeded in this environment
     * (lots and the region/port directories are seeded independently).
     *
     * No `reference` is set here — ShippingConsignment::booted() assigns
     * one (e.g. "CNG-2026-A1B2C3") automatically on create, so this
     * seeder leaves model events enabled rather than using
     * WithoutModelEvents like most seeders in this app.
     */
    public function run(): void
    {
        $consignments = [
            [
                'lot_number' => 'LOT-001',
                'origin_region' => 'Bugisu',
                'export_port_code' => 'KEMBA',
                'destination_port_code' => 'AEJEA',
                'transport_mode' => 'ocean',
                'packaging_format' => 'GrainPro Hermetic Bags (60kg)',
                'target_ship_date' => now()->addDays(10)->toDateString(),
            ],
            [
                'lot_number' => '09877',
                'origin_region' => 'Mount Elgon',
                'export_port_code' => 'TZDAR',
                'destination_port_code' => 'NLRTM',
                'transport_mode' => 'ocean',
                'packaging_format' => 'Standard Jute Sacks (60kg)',
                'target_ship_date' => now()->addDays(16)->toDateString(),
            ],
            [
                'lot_number' => '0986',
                'origin_region' => 'Mubende',
                'export_port_code' => 'KEMBA',
                'destination_port_code' => 'DEHAM',
                'transport_mode' => 'road',
                'packaging_format' => 'Standard Jute Sacks (60kg)',
                'target_ship_date' => now()->addDays(21)->toDateString(),
            ],
        ];

        foreach ($consignments as $data) {
            $lot = Lot::query()->where('lot_number', $data['lot_number'])->where('status', 'ready')->first();

            if (! $lot) {
                continue;
            }

            $originRegion = CoffeeGrowingRegion::query()->where('region', $data['origin_region'])->first();
            $exportPort = ShippingPort::query()->where('code', $data['export_port_code'])->first();
            $destinationPort = ShippingPort::query()->where('code', $data['destination_port_code'])->first();

            ShippingConsignment::query()->updateOrCreate(
                ['lot_id' => $lot->id],
                [
                    'user_id' => $lot->user_id,
                    'origin_region_id' => $originRegion?->id,
                    'export_port_id' => $exportPort?->id,
                    'destination_port_id' => $destinationPort?->id,
                    'quantity_bags' => $lot->quantity_bags,
                    'net_weight_kg' => $lot->net_weight_kg,
                    'packaging_format' => $data['packaging_format'],
                    'transport_mode' => $data['transport_mode'],
                    'target_ship_date' => $data['target_ship_date'],
                    'status' => 'ready',
                ],
            );
        }
    }
}
