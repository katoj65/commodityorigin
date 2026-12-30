<?php

namespace App\Services;

use Closure;

/** Shares identical discovery results within one chat request only. */
class AiChatDiscoveryCache
{
    private array $results = [];

    /** @return array<int, array<string, mixed>> */
    public function remember(int $userId, array $criteria, int $limit, Closure $search): array
    {
        $keyData = ['user_id' => $userId, 'criteria' => $this->canonicalize($criteria), 'limit' => $limit];
        $key = hash('sha256', json_encode($keyData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $this->results[$key] ??= $search();
    }

    private function canonicalize(array $values): array
    {
        foreach ($values as &$value) {
            if (is_array($value)) {
                $value = $this->canonicalize($value);
            }
        }
        unset($value);

        if (! array_is_list($values)) {
            ksort($values);
        }

        return $values;
    }
}
