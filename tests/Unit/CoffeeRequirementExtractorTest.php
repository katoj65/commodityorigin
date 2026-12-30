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
            'obusta' => ['coffee_type' => 'Robusta'],
            'Obusta coffee' => ['coffee_type' => 'Robusta'],
            'Find me OBUSTA beans' => ['coffee_type' => 'Robusta'],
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

    public function test_coffee_grade_is_extracted_from_query_so_near_grade_listings_can_be_ranked(): void
    {
        $actual = (new CoffeeRequirementExtractor)->normalize([
            'query' => 'Find me Robusta AA grade',
        ]);

        $this->assertSame([
            'coffee_type' => 'Robusta',
            'grade' => 'AA',
        ], $actual);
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

    public function test_common_buyer_language_extracts_quantity_price_unit_and_destination(): void
    {
        $extractor = new CoffeeRequirementExtractor;

        $this->assertSame([
            'coffee_type' => 'Robusta',
            'origin_country' => 'Uganda',
            'minimum_quantity' => 2.0,
            'quantity_unit' => 'tonnes',
        ], $extractor->normalize(['query' => 'I need 2 tonnes of Robusta from Uganda.']));

        $this->assertSame([
            'coffee_type' => 'Arabica',
            'processing_method' => 'Natural',
        ], $extractor->normalize(['query' => 'Find natural-processed Arabica']));

        $this->assertSame([
            'maximum_price' => 5.0,
            'currency' => 'USD',
            'price_unit' => 'kg',
        ], $extractor->normalize(['query' => 'Show me coffee below $5/kg']));

        $this->assertSame([
            'delivery_destination' => 'Dubai',
        ], $extractor->normalize(['query' => 'Find coffee suitable for a café in Dubai']));
    }

    public function test_structured_requirements_win_without_leaking_them_back_into_free_text(): void
    {
        $actual = (new CoffeeRequirementExtractor)->normalize([
            'query' => 'Robusta from Uganda, 2 tonnes, under $5/kg to Dubai',
            'coffee_type' => 'Arabica',
            'minimum_quantity' => 1,
        ]);

        $this->assertSame([
            'coffee_type' => 'Arabica',
            'minimum_quantity' => 1,
            'origin_country' => 'Uganda',
            'quantity_unit' => 'tonnes',
            'maximum_price' => 5.0,
            'currency' => 'USD',
            'price_unit' => 'kg',
            'delivery_destination' => 'Dubai',
        ], $actual);
    }
}
