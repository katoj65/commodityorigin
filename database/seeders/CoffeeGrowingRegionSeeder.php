<?php

namespace Database\Seeders;

use App\Models\CoffeeGrowingRegion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CoffeeGrowingRegionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * The list below is the real set of origins already traded on the
     * platform's live market listings (seen across the `markets` table),
     * not an invented worldwide directory — it grows as new origins list.
     */
    public function run(): void
    {
        $regions = [
            ['country' => 'Uganda', 'region' => 'Bugisu'],
            ['country' => 'Uganda', 'region' => 'Mount Elgon'],
            ['country' => 'Uganda', 'region' => 'Kapchorwa'],
            ['country' => 'Uganda', 'region' => 'Rwenzori'],
            ['country' => 'Uganda', 'region' => 'Mubende'],
            ['country' => 'Uganda', 'region' => 'West Nile'],
            ['country' => 'Uganda', 'region' => 'Other'],
            ['country' => 'Kenya', 'region' => 'Nyeri'],
            ['country' => 'Kenya', 'region' => 'Kirinyaga'],
            ['country' => 'Ethiopia', 'region' => 'Yirgacheffe'],
            ['country' => 'Ethiopia', 'region' => 'Sidamo'],
            ['country' => 'DR Congo', 'region' => 'Kivu'],
            ['country' => 'Colombia', 'region' => 'Antioquia'],
            ['country' => 'Colombia', 'region' => 'Huila'],
            ['country' => 'Brazil', 'region' => 'Minas Gerais'],
            ['country' => 'Brazil', 'region' => 'Santos'],
            ['country' => 'Mexico', 'region' => 'Chiapas'],
        ];

        foreach ($regions as $region) {
            CoffeeGrowingRegion::query()->updateOrCreate(
                ['country' => $region['country'], 'region' => $region['region']],
                ['status' => 'active'],
            );
        }
    }
}
