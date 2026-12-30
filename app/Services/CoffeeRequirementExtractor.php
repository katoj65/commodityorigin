<?php

namespace App\Services;

class CoffeeRequirementExtractor
{
    /** @var array<string, string> */
    private const ORIGINS = [
        'uganda' => 'Uganda', 'ugandan' => 'Uganda',
        'kenya' => 'Kenya', 'kenyan' => 'Kenya',
        'ethiopia' => 'Ethiopia', 'ethiopian' => 'Ethiopia',
        'tanzania' => 'Tanzania', 'tanzanian' => 'Tanzania',
        'rwanda' => 'Rwanda', 'burundi' => 'Burundi',
        'colombia' => 'Colombia', 'colombian' => 'Colombia',
        'brazil' => 'Brazil', 'brazilian' => 'Brazil',
        'vietnam' => 'Vietnam', 'vietnamese' => 'Vietnam',
        'indonesia' => 'Indonesia', 'indonesian' => 'Indonesia',
        'guatemala' => 'Guatemala', 'honduras' => 'Honduras',
        'costa rica' => 'Costa Rica', 'peru' => 'Peru',
        'mexico' => 'Mexico', 'india' => 'India',
    ];

    /** @var array<string, string> */
    private const PROCESSING = [
        'pulped natural' => 'Pulped Natural',
        'wet hulled' => 'Wet Hulled',
        'wet-hulled' => 'Wet Hulled',
        'semi washed' => 'Semi-Washed',
        'semi-washed' => 'Semi-Washed',
        'honey processed' => 'Honey',
        'honey process' => 'Honey',
        'natural processed' => 'Natural',
        'natural-processed' => 'Natural',
        'naturally processed' => 'Natural',
        'washed' => 'Washed',
        'natural' => 'Natural',
        'honey' => 'Honey',
        'anaerobic' => 'Anaerobic',
    ];

    /** @var array<string, string> */
    private const DESTINATIONS = [
        'united arab emirates' => 'United Arab Emirates',
        'uae' => 'UAE', 'dubai' => 'Dubai', 'abu dhabi' => 'Abu Dhabi',
        'saudi arabia' => 'Saudi Arabia', 'riyadh' => 'Riyadh', 'jeddah' => 'Jeddah',
        'qatar' => 'Qatar', 'doha' => 'Doha', 'kuwait' => 'Kuwait',
        'oman' => 'Oman', 'muscat' => 'Muscat', 'bahrain' => 'Bahrain',
        'kampala' => 'Kampala', 'mombasa' => 'Mombasa', 'nairobi' => 'Nairobi',
        'london' => 'London', 'rotterdam' => 'Rotterdam', 'hamburg' => 'Hamburg',
        'new york' => 'New York', 'los angeles' => 'Los Angeles',
    ];

    /**
     * Normalize supported natural-language coffee requirements into tool fields.
     * Existing structured values take precedence over inferred text.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     */
    public function normalize(array $criteria): array
    {
        $query = trim((string) ($criteria['query'] ?? ''));
        $removals = [];

        $typeFromText = $this->coffeeTypeIn($query);
        $typeFromValue = $this->coffeeTypeIn((string) ($criteria['coffee_type'] ?? ''));
        if ($typeFromValue !== null) {
            $criteria['coffee_type'] = $typeFromValue;
        } elseif ($typeFromText !== null) {
            $criteria['coffee_type'] = $typeFromText;
        }
        if ($typeFromText !== null) {
            $removals[] = '/\b(?:robusta|obusta|arabica)\b/i';
        }

        $originFromText = $this->originIn($query);
        $originFromValue = $this->originIn((string) ($criteria['origin_country'] ?? ''));
        if ($originFromValue !== null) {
            $criteria['origin_country'] = $originFromValue['value'];
        } elseif ($originFromText !== null) {
            $criteria['origin_country'] = $originFromText['value'];
        }
        if ($originFromText !== null) {
            $removals[] = $originFromText['pattern'];
        }

        $processingFromText = $this->processingIn($query);
        $processingFromValue = $this->processingIn((string) ($criteria['processing_method'] ?? ''));
        if ($processingFromValue !== null) {
            $criteria['processing_method'] = $processingFromValue['value'];
        } elseif ($processingFromText !== null) {
            $criteria['processing_method'] = $processingFromText['value'];
        }
        if ($processingFromText !== null) {
            $removals[] = $processingFromText['pattern'];
        }

        $gradeFromText = $this->gradeIn($query);
        if (filled($criteria['grade'] ?? null)) {
            $criteria['grade'] = trim((string) $criteria['grade']);
        } elseif ($gradeFromText !== null) {
            $criteria['grade'] = $gradeFromText['value'];
        }
        if ($gradeFromText !== null) {
            $removals[] = $gradeFromText['pattern'];
        }

        $quantity = $this->quantityIn($query);
        if ($quantity !== null) {
            if (! is_numeric($criteria['minimum_quantity'] ?? null)) {
                $criteria['minimum_quantity'] = $quantity['value'];
            }
            if (! filled($criteria['quantity_unit'] ?? null)) {
                $criteria['quantity_unit'] = $quantity['unit'];
            }
            $removals[] = $quantity['pattern'];
        } elseif (filled($criteria['quantity_unit'] ?? null)) {
            $criteria['quantity_unit'] = $this->quantityUnit((string) $criteria['quantity_unit']);
        }

        $budget = $this->budgetIn($query);
        if ($budget !== null) {
            if (! is_numeric($criteria['maximum_price'] ?? null)) {
                $criteria['maximum_price'] = $budget['value'];
                if ($budget['currency'] !== null) {
                    $criteria['currency'] = $budget['currency'];
                }
                if ($budget['unit'] !== null) {
                    $criteria['price_unit'] = $budget['unit'];
                }
            }
            $removals[] = $budget['pattern'];
        }
        if (filled($criteria['currency'] ?? null)) {
            $criteria['currency'] = $this->currency((string) $criteria['currency']) ?? strtoupper(trim((string) $criteria['currency']));
        }
        if (filled($criteria['price_unit'] ?? null)) {
            $criteria['price_unit'] = $this->quantityUnit((string) $criteria['price_unit']);
        }

        $destination = $this->destinationIn($query);
        if (filled($criteria['delivery_destination'] ?? null)) {
            $criteria['delivery_destination'] = trim((string) $criteria['delivery_destination']);
        } elseif ($destination !== null) {
            $criteria['delivery_destination'] = $destination['value'];
        }
        if ($destination !== null) {
            $removals[] = $destination['pattern'];
        }

        foreach ($removals as $pattern) {
            $query = preg_replace($pattern, ' ', $query) ?? $query;
        }
        $query = preg_replace('/\b(?:find|show|search|me|i|need|want|looking|my|for|a|an|the|coffee|coffees|bean|beans|from|in|to|under|below|less|than|up|of|per|kg|kgs|kilogram|kilograms|mt|tonne|tonnes|caf[eé]|coffee\s+shop|roastery|roasteries|business|suitable|deliver|delivery)\b/iu', ' ', $query) ?? $query;
        $query = trim(preg_replace('/[^\pL\pN._-]+/u', ' ', $query) ?? $query);
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        $query = trim($query, " \t\n\r\0\x0B.,;:!?");

        if ($query === '') {
            unset($criteria['query']);
        } else {
            $criteria['query'] = $query;
        }

        return $criteria;
    }

    private function coffeeTypeIn(string $value): ?string
    {
        preg_match_all('/\b(robusta|obusta|arabica)\b/i', $value, $matches);
        $types = array_values(array_unique(array_map(
            static fn (string $type): string => in_array(mb_strtolower($type), ['robusta', 'obusta'], true) ? 'Robusta' : 'Arabica',
            $matches[1] ?? [],
        )));

        return count($types) === 1 ? $types[0] : null;
    }

    /** @return array{value: string, pattern: string}|null */
    private function originIn(string $value): ?array
    {
        $aliases = array_keys(self::ORIGINS);
        usort($aliases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($aliases as $alias) {
            $pattern = '/\b'.preg_quote($alias, '/').'\b/i';
            if (preg_match($pattern, $value) === 1) {
                return ['value' => self::ORIGINS[$alias], 'pattern' => $pattern];
            }
        }

        return null;
    }

    /** @return array{value: string, pattern: string}|null */
    private function processingIn(string $value): ?array
    {
        $aliases = array_keys(self::PROCESSING);
        usort($aliases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($aliases as $alias) {
            $pattern = '/\b'.preg_quote($alias, '/').'\b/i';
            if (preg_match($pattern, $value) === 1) {
                return ['value' => self::PROCESSING[$alias], 'pattern' => $pattern];
            }
        }

        return null;
    }

    /** @return array{value: string, pattern: string}|null */
    private function gradeIn(string $value): ?array
    {
        if (preg_match('/\b(?:grade\s*(?:of\s*)?)?(AA|AB|FAQ|PB)(?:\s+grade)?\b/i', $value, $match) !== 1) {
            return null;
        }

        return [
            'value' => strtoupper($match[1]),
            'pattern' => '/'.preg_quote($match[0], '/').'/i',
        ];
    }

    /** @return array{value: float, unit: string, pattern: string}|null */
    private function quantityIn(string $value): ?array
    {
        if (preg_match('/\b(\d[\d,]*(?:\.\d+)?)\s*(metric\s+tons?|tonnes?|tons?|mts?|kgs?|kilograms?)\b/i', $value, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }
        $quantity = (float) str_replace(',', '', $match[1][0]);
        $unit = $this->quantityUnit($match[2][0]);
        $fullPattern = '/'.preg_quote($match[0][0], '/').'/i';

        return ['value' => $quantity, 'unit' => $unit, 'pattern' => $fullPattern];
    }

    /** @return array{value: float, currency: ?string, unit: ?string, pattern: string}|null */
    private function budgetIn(string $value): ?array
    {
        $pattern = '/\b(?:under|below|less\s+than|up\s+to|maximum(?:\s+of)?|max(?:imum)?\s+budget(?:\s+of)?|budget(?:\s+of|\s+is))\s*(US\$|\$|USD|€|EUR|£|GBP)?\s*(\d[\d,]*(?:\.\d+)?)\s*(USD|EUR|GBP|AED|US\s+dollars?|dollars?|euros?|pounds?)?\s*(?:\/\s*(kg|kgs|kilograms?|mt|tonnes?|tons?)|per\s+(kg|kgs|kilograms?|mt|tonnes?|tons?))?/iu';
        if (preg_match($pattern, $value, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $currencyToken = ($match[1][0] ?? '').' '.($match[3][0] ?? '');
        $unitToken = ($match[4][0] ?? '').' '.($match[5][0] ?? '');
        return [
            'value' => (float) str_replace(',', '', $match[2][0]),
            'currency' => $this->currency($currencyToken),
            'unit' => trim($unitToken) !== '' ? $this->quantityUnit(trim($unitToken)) : null,
            'pattern' => '/'.preg_quote($match[0][0], '/').'/iu',
        ];
    }

    /** @return array{value: string, pattern: string}|null */
    private function destinationIn(string $value): ?array
    {
        $aliases = array_keys(self::DESTINATIONS);
        usort($aliases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($aliases as $alias) {
            $place = preg_quote($alias, '/');
            $pattern = '/\b(?:to|in|for\s+(?:my|a|an|the)\s+(?:caf[eé]|coffee\s+shop|roastery|business)\s+in)\s+(?:the\s+)?'.$place.'\b/i';
            if (preg_match($pattern, $value, $match) === 1) {
                return ['value' => self::DESTINATIONS[$alias], 'pattern' => '/'.preg_quote($match[0], '/').'/i'];
            }
        }

        return null;
    }

    private function currency(string $value): ?string
    {
        $value = mb_strtolower(trim($value));
        if ($value === '') return null;
        if (str_contains($value, '€') || preg_match('/\beur\b|\beuros?\b/i', $value)) return 'EUR';
        if (str_contains($value, '£') || preg_match('/\bgbp\b|\bpounds?\b/i', $value)) return 'GBP';
        if (preg_match('/\baed\b|\bdirhams?\b/i', $value)) return 'AED';
        if (str_contains($value, '$') || preg_match('/\busd\b|\bus\s+dollars?\b|\bdollars?\b/i', $value)) return 'USD';

        return null;
    }

    private function quantityUnit(string $value): string
    {
        $normalized = mb_strtolower(trim($value));

        return match (true) {
            in_array($normalized, ['kg', 'kgs', 'kilogram', 'kilograms'], true) => 'kg',
            in_array($normalized, ['mt', 'mts', 'tonne', 'tonnes', 'ton', 'tons', 'metric ton', 'metric tons'], true) => 'tonnes',
            default => trim($value),
        };
    }
}
