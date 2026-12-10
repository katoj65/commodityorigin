<?php

namespace Database\Seeders;

use App\Models\PurchaseDueDiligenceChecklistItem;
use Illuminate\Database\Seeder;

class PurchaseDueDiligenceChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['slug' => 'buyer-business-identity', 'name' => 'Buyer business identity and registration', 'description' => 'Review the buyer business profile and registration evidence.'],
            ['slug' => 'seller-business-identity', 'name' => 'Seller business identity and registration', 'description' => 'Review the seller business profile and registration evidence.'],
            ['slug' => 'authorised-representatives', 'name' => 'Authorised business representatives', 'description' => 'Confirm each signer is linked to the represented business.'],
            ['slug' => 'agreement-signatures-integrity', 'name' => 'Agreement signatures and document integrity', 'description' => 'Verify both signatures refer to the same agreement hash.'],
            ['slug' => 'coffee-availability', 'name' => 'Coffee availability evidence', 'description' => 'Review seller inventory or supporting availability records.'],
            ['slug' => 'origin-traceability', 'name' => 'Origin and traceability information', 'description' => 'Review available lot origin and traceability evidence.'],
            ['slug' => 'export-compliance', 'name' => 'Export and compliance documentation', 'description' => 'Review applicable export and compliance documents for this transaction.'],
            ['slug' => 'commercial-terms', 'name' => 'Final commercial terms', 'description' => 'Check the agreement terms against the approved quotation version.'],
        ];

        foreach ($items as $index => $item) {
            PurchaseDueDiligenceChecklistItem::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [...$item, 'sort_order' => ($index + 1) * 10, 'is_active' => true],
            );
        }
    }
}
