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
        return 'Search currently public, live Bean Origin coffee listings and their unclaimed seller offers. Extract Arabica/Robusta, origin, and processing terms into their dedicated structured fields. Keep query only for remaining distinctive free text. It is read-only and never reserves or buys inventory.';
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
            'pricing_basis' => ['nullable', 'string', 'max:40'],
            'incoterm' => ['nullable', 'string', 'max:20'],
            'delivery_destination' => ['nullable', 'string', 'max:120'],
        ]);

        $criteria = $this->requirements->normalize($criteria);
        $results = $this->discovery->search($criteria, $this->buyerId);

        return json_encode([
            'count' => count($results),
            'results' => $results,
            'message' => $results === []
                ? 'No eligible public listing matched the supplied details. Do not invent listings or offers.'
                : 'These are marketplace records. Missing fields are unknown; do not infer or fabricate them.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Remaining distinctive free text or an exact listing reference after recognized coffee attributes have been extracted.'),
            'coffee_type' => $schema->string()->description('Structured coffee type. Use exactly Arabica or Robusta when the buyer asks for either, regardless of capitalization.'),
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
            'pricing_basis' => $schema->string()->description('Requested listing price basis.'),
            'incoterm' => $schema->string()->description('Requested Incoterm.'),
            'delivery_destination' => $schema->string()->description('Requested delivery destination.'),
        ];
    }
}
