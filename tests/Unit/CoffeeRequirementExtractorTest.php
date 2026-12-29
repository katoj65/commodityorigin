<?php

namespace Tests\Unit;

use App\Services\CoffeeRequirementExtractor;
use PHPUnit\Framework\TestCase;

class CoffeeRequirementExtractorTest extends TestCase
{
    public function test_simple_coffee_requests_are_moved_into_structured_criteria(): void
    {
        $extractor = new CoffeeRequirementExtractor;

        $cases = [
            'Find me robusta coffee' => ['coffee_type' => 'Robusta'],
            'Robusta coffee' => ['coffee_type' => 'Robusta'],
            'Arabica beans' => ['coffee_type' => 'Arabica'],
            'Ugandan Robusta' => ['coffee_type' => 'Robusta', 'origin_country' => 'Uganda'],
            'Natural Robusta from Uganda' => [
                'coffee_type' => 'Robusta',
                'origin_country' => 'Uganda',
                'processing_method' => 'Natural',
            ],
            'fInD mE rObUsTa cOfFeE' => ['coffee_type' => 'Robusta'],
            'ARABICA beans' => ['coffee_type' => 'Arabica'],
        ];

        foreach ($cases as $query => $expected) {
            $actual = $extractor->normalize(['query' => $query]);

            $this->assertSame($expected, $actual, $query);
        }
    }

    public function test_structured_values_are_canonicalized_and_repeated_terms_are_removed_from_query(): void
    {
        $actual = (new CoffeeRequirementExtractor)->normalize([
            'coffee_type' => 'rObUsTa',
            'origin_country' => 'ugandan',
            'processing_method' => 'natural',
            'query' => 'Robusta coffee from Uganda Natural Yirgacheffe',
        ]);

        $this->assertSame([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
            'processing_method' => 'Natural',
            'query' => 'Yirgacheffe',
        ], $actual);
    }

    public function test_genuine_free_text_is_preserved_without_inventing_requirements(): void
    {
        $actual = (new CoffeeRequirementExtractor)->normalize(['query' => 'Yirgacheffe reserve']);

        $this->assertSame(['query' => 'Yirgacheffe reserve'], $actual);
        $this->assertArrayNotHasKey('coffee_type', $actual);
        $this->assertArrayNotHasKey('origin_country', $actual);
        $this->assertArrayNotHasKey('minimum_quantity', $actual);
        $this->assertArrayNotHasKey('maximum_price', $actual);
        $this->assertArrayNotHasKey('delivery_destination', $actual);
    }
}
