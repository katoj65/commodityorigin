<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\FarmSustainabilityMetric;
use Illuminate\Database\Eloquent\Collection;

class FarmSustainabilityMetricService
{
    /** @return Collection<int, FarmSustainabilityMetric> */
    public function forFarm(Farm $farm): Collection
    {
        return $farm->sustainabilityMetrics()
            ->with('creator')
            ->orderByDesc('observation_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function store(Farm $farm, array $data, ?int $administratorId): FarmSustainabilityMetric
    {
        return $farm->sustainabilityMetrics()->create([
            ...$data,
            'created_by_user_id' => $administratorId,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(FarmSustainabilityMetric $metric, array $data): FarmSustainabilityMetric
    {
        $metric->update($data);

        return $metric->refresh();
    }

    public function delete(FarmSustainabilityMetric $metric): void
    {
        $metric->delete();
    }
}
