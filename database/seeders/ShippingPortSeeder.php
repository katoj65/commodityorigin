<?php

namespace Database\Seeders;

use App\Models\ShippingPort;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShippingPortSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with the major real-world ports that
     * handle the global green coffee trade — the export gateways used by
     * coffee-growing origins (including Uganda's own corridor via Mombasa
     * and Dar es Salaam) and the main import hubs on the consuming side.
     */
    public function run(): void
    {
        $ports = [
            // East Africa — export gateways (incl. landlocked Uganda's corridor)
            ['name' => 'Port of Mombasa', 'code' => 'KEMBA', 'country' => 'Kenya', 'region' => 'East Africa'],
            ['name' => 'Port of Dar es Salaam', 'code' => 'TZDAR', 'country' => 'Tanzania', 'region' => 'East Africa'],
            ['name' => 'Port of Djibouti', 'code' => 'DJJIB', 'country' => 'Djibouti', 'region' => 'East Africa'],

            // South America — export gateways
            ['name' => 'Port of Santos', 'code' => 'BRSSZ', 'country' => 'Brazil', 'region' => 'South America'],
            ['name' => 'Port of Paranaguá', 'code' => 'BRPNG', 'country' => 'Brazil', 'region' => 'South America'],
            ['name' => 'Port of Cartagena', 'code' => 'COCTG', 'country' => 'Colombia', 'region' => 'South America'],
            ['name' => 'Port of Buenaventura', 'code' => 'COBUN', 'country' => 'Colombia', 'region' => 'South America'],

            // Southeast Asia — export gateways
            ['name' => 'Port of Ho Chi Minh City (Cat Lai)', 'code' => 'VNSGN', 'country' => 'Vietnam', 'region' => 'Southeast Asia'],
            ['name' => 'Port of Tanjung Priok (Jakarta)', 'code' => 'IDJKT', 'country' => 'Indonesia', 'region' => 'Southeast Asia'],

            // Europe — import/consumption hubs
            ['name' => 'Port of Rotterdam', 'code' => 'NLRTM', 'country' => 'Netherlands', 'region' => 'Europe'],
            ['name' => 'Port of Hamburg', 'code' => 'DEHAM', 'country' => 'Germany', 'region' => 'Europe'],
            ['name' => 'Port of Antwerp', 'code' => 'BEANR', 'country' => 'Belgium', 'region' => 'Europe'],

            // Middle East — transshipment / re-export hub
            ['name' => 'Jebel Ali Port', 'code' => 'AEJEA', 'country' => 'United Arab Emirates', 'region' => 'Middle East'],

            // North America — import/consumption hub
            ['name' => 'Port of New York and New Jersey', 'code' => 'USNYC', 'country' => 'United States', 'region' => 'North America'],
        ];

        foreach ($ports as $port) {
            ShippingPort::query()->updateOrCreate(
                ['code' => $port['code']],
                [
                    'name' => $port['name'],
                    'country' => $port['country'],
                    'region' => $port['region'],
                    'status' => 'active',
                ],
            );
        }
    }
}
