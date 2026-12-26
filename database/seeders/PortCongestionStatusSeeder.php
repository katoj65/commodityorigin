<?php

namespace Database\Seeders;

use App\Models\PortCongestionStatus;
use App\Models\ShippingPort;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PortCongestionStatusSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a baseline congestion snapshot for every shipping port. These
     * are illustrative starting figures, not a live feed — meant to be
     * refreshed as real congestion data becomes available, the same way
     * the port's own "status" column is a current-state flag rather than
     * a history log.
     *
     * `priority` ranks each row for display ordering (1 = shown first),
     * independent of congestion_level — it reflects how central the port
     * is to the coffee trade right now, so a severely congested minor port
     * doesn't crowd out the major corridors.
     */
    public function run(): void
    {
        $statuses = [
            'BRSSZ' => ['priority' => 1, 'congestion_level' => 'high', 'average_wait_days' => 6.5, 'vessels_waiting' => 14, 'notes' => 'Persistent berth queues during the Brazilian harvest season.'],
            'KEMBA' => ['priority' => 2, 'congestion_level' => 'moderate', 'average_wait_days' => 2.5, 'vessels_waiting' => 6, 'notes' => 'Routine delays during the East African export peak.'],
            'VNSGN' => ['priority' => 3, 'congestion_level' => 'moderate', 'average_wait_days' => 3.2, 'vessels_waiting' => 8, 'notes' => null],
            'TZDAR' => ['priority' => 4, 'congestion_level' => 'moderate', 'average_wait_days' => 3.0, 'vessels_waiting' => 5, 'notes' => null],
            'NLRTM' => ['priority' => 5, 'congestion_level' => 'low', 'average_wait_days' => 1.0, 'vessels_waiting' => 5, 'notes' => null],
            'DEHAM' => ['priority' => 6, 'congestion_level' => 'low', 'average_wait_days' => 0.8, 'vessels_waiting' => 3, 'notes' => null],
            'BEANR' => ['priority' => 7, 'congestion_level' => 'low', 'average_wait_days' => 0.9, 'vessels_waiting' => 4, 'notes' => null],
            'USNYC' => ['priority' => 8, 'congestion_level' => 'moderate', 'average_wait_days' => 2.2, 'vessels_waiting' => 5, 'notes' => null],
            'AEJEA' => ['priority' => 9, 'congestion_level' => 'low', 'average_wait_days' => 1.1, 'vessels_waiting' => 6, 'notes' => null],
            'BRPNG' => ['priority' => 10, 'congestion_level' => 'moderate', 'average_wait_days' => 3.5, 'vessels_waiting' => 7, 'notes' => null],
            'COCTG' => ['priority' => 11, 'congestion_level' => 'low', 'average_wait_days' => 1.2, 'vessels_waiting' => 3, 'notes' => null],
            'COBUN' => ['priority' => 12, 'congestion_level' => 'moderate', 'average_wait_days' => 2.8, 'vessels_waiting' => 5, 'notes' => null],
            'IDJKT' => ['priority' => 13, 'congestion_level' => 'low', 'average_wait_days' => 1.5, 'vessels_waiting' => 4, 'notes' => null],
            'DJJIB' => ['priority' => 14, 'congestion_level' => 'low', 'average_wait_days' => 1.0, 'vessels_waiting' => 2, 'notes' => null],
        ];

        foreach ($statuses as $code => $status) {
            $port = ShippingPort::query()->where('code', $code)->first();

            if (! $port) {
                continue;
            }

            PortCongestionStatus::query()->updateOrCreate(
                ['shipping_port_id' => $port->id],
                [...$status, 'reported_at' => now()],
            );
        }
    }
}
