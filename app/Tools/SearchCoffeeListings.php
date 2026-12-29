<?php

namespace App\Tools;

use App\Services\CoffeeDiscoveryService;
use App\Services\CoffeeRequirementExtractor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchCoffeeListings implements Tool
{
    public function __construct(
        private readonly CoffeeDiscoveryService $discovery,
        private readonly CoffeeRequirementExtractor $requirements,
        private readonly int $buyerId,
    ) {
    }

    public function description(): Stringable|string
    {
        return 'Search actual public, live, non-demo coffee listings from the Bean Origin markets table and their linked unclaimed seller offers. Extract Arabica/Robusta (including the common typo obusta), origin, processing, quantity, budget, currency, and destination into dedicated structured fields when stated. Keep query only for remaining distinctive free text. The match field is exact only when every stated requirement is met; alternatives include unmet_requirements and cannot be treated as satisfying the full request. Evaluate market asking prices and each linked offer price in its own currency. Describe an offer only when it appears in the results offers array. If no eligible public listings match, report that Bean Origin has no matching listings for these criteria; do not claim coffee is unavailable elsewhere. Do not claim a full-record lookup. This tool is read-only and never reserves or buys inventory.';
    }

    public function handle(Request $request): Stringable|string
    {
        $criteria = $request->validate([
            'query' => ['nullable', 'string', 'max:120'],
            'coffee_type' => ['nullable', 'string', 'max:40'],
            'origin_country' => ['nullable', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:80'],
            'grade' => ['nullable', 'string', 'max:80'],
            'screen_size' => ['nullable', 'string', 'max:40'],
            'processing_method' => ['nullable', 'string', 'max:80'],
            'farm_name' => ['nullable', 'string', 'max:120'],
            'minimum_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:20'],
            'seller_name' => ['nullable', 'string', 'max:120'],
            'maximum_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'price_unit' => ['nullable', 'string', 'max:20'],
            'pricing_basis' => ['nullable', 'string', 'max:40'],
            'incoterm' => ['nullable', 'string', 'max:20'],
            'delivery_destination' => ['nullable', 'string', 'max:120'],
        ]);

        $criteria = $this->requirements->normalize($criteria);
        $results = $this->discovery->search($criteria, $this->buyerId);

        return json_encode([
            'criteria' => array_filter($criteria, fn ($value): bool => $value !== null && $value !== ''),
            'count' => count($results),
            'results' => $results,
            'message' => $results === []
                ? 'No eligible public listing record was found in the Bean Origin marketplace for these criteria. This does not establish whether coffee is available elsewhere.'
                : 'These are actual Bean Origin market records. Listing prices and linked offer prices are separate. Missing fields are unknown; do not infer or fabricate them.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Remaining distinctive free text or an exact listing reference after recognized coffee attributes have been extracted.'),
            'coffee_type' => $schema->string()->description('Structured coffee type. Use exactly Arabica or Robusta when the buyer asks for either, regardless of capitalization. Interpret the common typo obusta as Robusta.'),
            'origin_country' => $schema->string()->description('Country of origin.'),
            'region' => $schema->string()->description('Origin region.'),
            'variety' => $schema->string()->description('Coffee variety.'),
            'grade' => $schema->string()->description('Coffee grade.'),
            'screen_size' => $schema->string()->description('Screen size.'),
            'processing_method' => $schema->string()->description('Coffee processing method.'),
            'farm_name' => $schema->string()->description('Farm name, if the listing has a recorded farm name.'),
            'minimum_quantity' => $schema->number()->description('Minimum requested quantity.'),
            'quantity_unit' => $schema->string()->description('Requested quantity unit, such as kg or MT.'),
            'seller_name' => $schema->string()->description('Seller name, if requested.'),
            'maximum_price' => $schema->number()->description('Maximum requested unit price.'),
            'currency' => $schema->string()->description('Requested three-letter currency code.'),
            'price_unit' => $schema->string()->description('Unit the buyer means for a maximum price, such as per kg or per tonne.'),
            'pricing_basis' => $schema->string()->description('Requested listing price basis.'),
            'incoterm' => $schema->string()->description('Requested Incoterm.'),
            'delivery_destination' => $schema->string()->description('Requested delivery destination.'),
        ];
    }
}
