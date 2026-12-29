<?php

namespace App\Services;

class CoffeeRequirementExtractor
{
    /**
     * Move supported coffee attributes from a natural-language query into
     * structured criteria while keeping any remaining search text intact.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     */
    public function normalize(array $criteria): array
    {
        $query = trim((string) ($criteria['query'] ?? ''));
        $typeFromText = $this->coffeeTypeIn($query);
        $hasStructuredType = filled($criteria['coffee_type'] ?? null);
        $structuredType = $this->coffeeTypeIn((string) ($criteria['coffee_type'] ?? ''));
        $extractType = ! $hasStructuredType || ($structuredType !== null && ($typeFromText === null || $structuredType === $typeFromText));

        if ($structuredType !== null) {
            $criteria['coffee_type'] = $structuredType;
        } elseif (! $hasStructuredType && $typeFromText !== null) {
            $criteria['coffee_type'] = $typeFromText;
        }

        $originFromText = $this->ugandaOriginIn($query);
        $hasStructuredOrigin = filled($criteria['origin_country'] ?? null);
        $structuredOrigin = $this->ugandaOriginIn((string) ($criteria['origin_country'] ?? ''));
        $extractOrigin = ! $hasStructuredOrigin || ($structuredOrigin !== null && ($originFromText === null || $structuredOrigin === $originFromText));
        if ($structuredOrigin !== null) {
            $criteria['origin_country'] = $structuredOrigin;
        } elseif (! $hasStructuredOrigin && $originFromText !== null) {
            $criteria['origin_country'] = $originFromText;
        }

        $processingFromText = $this->naturalProcessingIn($query);
        $hasStructuredProcessing = filled($criteria['processing_method'] ?? null);
        $structuredProcessing = $this->naturalProcessingIn((string) ($criteria['processing_method'] ?? ''));
        $extractProcessing = ! $hasStructuredProcessing || ($structuredProcessing !== null && ($processingFromText === null || $structuredProcessing === $processingFromText));
        if ($structuredProcessing !== null) {
            $criteria['processing_method'] = $structuredProcessing;
        } elseif (! $hasStructuredProcessing && $processingFromText !== null) {
            $criteria['processing_method'] = $processingFromText;
        }

        if ($query !== '') {
            if ($extractType && $typeFromText !== null) {
                $query = preg_replace('/\b(?:robusta|arabica)\b/i', ' ', $query) ?? $query;
            }
            if ($extractProcessing && $processingFromText !== null) {
                $query = preg_replace('/\bnatural\b/i', ' ', $query) ?? $query;
            }
            if ($extractOrigin && $originFromText !== null) {
                $query = preg_replace('/\b(?:uganda|ugandan)\b/i', ' ', $query) ?? $query;
            }
            $query = preg_replace('/\b(?:find|show|search|me|for|a|an|the|coffee|coffees|bean|beans|from|in)\b/i', ' ', $query) ?? $query;
            $query = trim(preg_replace('/[^\pL\pN._-]+/u', ' ', $query) ?? $query);
            $query = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        }

        if ($query === '') {
            unset($criteria['query']);
        } else {
            $criteria['query'] = $query;
        }

        return $criteria;
    }

    private function coffeeTypeIn(string $value): ?string
    {
        preg_match_all('/\b(robusta|arabica)\b/i', $value, $matches);
        $types = array_values(array_unique(array_map('mb_strtolower', $matches[1] ?? [])));

        return count($types) !== 1 ? null : match ($types[0]) {
            'robusta' => 'Robusta',
            'arabica' => 'Arabica',
            default => null,
        };
    }

    private function ugandaOriginIn(string $value): ?string
    {
        return preg_match('/\b(?:uganda|ugandan)\b/i', $value) === 1 ? 'Uganda' : null;
    }

    private function naturalProcessingIn(string $value): ?string
    {
        return preg_match('/\bnatural\b/i', $value) === 1 ? 'Natural' : null;
    }
}
