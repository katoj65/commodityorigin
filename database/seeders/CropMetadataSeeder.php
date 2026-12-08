<?php

namespace Database\Seeders;

use App\Models\CropMetadata;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CropMetadataSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Seed common crops documented by Ugandan agricultural sources. */
    public function run(): void
    {
        $crops = [
            ['maize', 'Maize'],
            ['beans', 'Beans'],
            ['sweet-potatoes', 'Sweet potatoes'],
            ['banana-food', 'Banana (food)'],
            ['groundnuts', 'Groundnuts'],
            ['cassava', 'Cassava'],
            ['sorghum', 'Sorghum'],
            ['millet', 'Millet'],
            ['sesame', 'Sesame (sim sim)'],
            ['soybeans', 'Soybeans'],
            ['irish-potatoes', 'Irish potatoes'],
            ['rice', 'Rice'],
            ['coffee', 'Coffee'],
            ['cowpeas', 'Cowpeas'],
            ['banana-beer', 'Banana (beer)'],
            ['tea', 'Tea'],
            ['cotton', 'Cotton'],
            ['tobacco', 'Tobacco'],
            ['cocoa', 'Cocoa'],
            ['avocado', 'Avocado'],
        ];

        foreach ($crops as $index => [$slug, $name]) {
            CropMetadata::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
