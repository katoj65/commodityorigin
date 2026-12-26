<?php

namespace Database\Seeders;

use App\Models\RelationshipOwnerMetadata;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RelationshipOwnerMetadataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $items = [
            ['relationship', 'owner-is-seller', 'Owner and seller are the same party'],
            ['relationship', 'cooperative-representative', 'Cooperative representative'],
            ['relationship', 'company-representative', 'Company representative'],
            ['relationship', 'authorized-agent', 'Authorized agent'],
            ['relationship', 'exporter-or-trader', 'Exporter or trader'],
            ['relationship', 'broker-or-intermediary', 'Broker or intermediary'],
            ['relationship', 'other-relationship', 'Other relationship'],
            ['authorization_type', 'proof-of-ownership', 'Proof of ownership'],
            ['authorization_type', 'cooperative-resolution', 'Cooperative resolution'],
            ['authorization_type', 'agency-mandate', 'Agency mandate'],
            ['authorization_type', 'power-of-attorney', 'Power of attorney'],
            ['authorization_type', 'sales-mandate', 'Sales mandate'],
            ['authorization_type', 'management-agreement', 'Management agreement'],
            ['authorization_type', 'other-written-authorization', 'Other written authorization'],
        ];

        foreach ($items as $index => [$category, $slug, $name]) {
            RelationshipOwnerMetadata::query()->updateOrCreate(
                ['category' => $category, 'slug' => $slug],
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
