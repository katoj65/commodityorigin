<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\FarmCropDistribution;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FarmCropDistributionService
{
    /** @param array<string, mixed> $data */
    public function create(Farm $farm, array $data, int $administratorId): FarmCropDistribution
    {
        return DB::transaction(function () use ($farm, $data, $administratorId): FarmCropDistribution {
            $lockedFarm = Farm::query()->whereKey($farm->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedFarm->cropDistributions()->whereNull('percentage_occupied')->exists()) {
                throw ValidationException::withMessages([
                    'percentage_occupied' => 'Enter an area percentage for each existing crop variety before adding another allocation.',
                ]);
            }
            $this->assertVarietyIsUnique($lockedFarm, $data);
            $this->assertAvailableAllocation($lockedFarm, (float) $data['percentage_occupied']);

            $distribution = $lockedFarm->cropDistributions()->create([
                ...$data,
                'created_by_user_id' => $administratorId,
            ]);

            return $distribution->load(['crop', 'cropVariety']);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Farm $farm, FarmCropDistribution $distribution, array $data): FarmCropDistribution
    {
        return DB::transaction(function () use ($farm, $distribution, $data): FarmCropDistribution {
            $lockedFarm = Farm::query()->whereKey($farm->getKey())->lockForUpdate()->firstOrFail();
            $this->assertVarietyIsUnique($lockedFarm, $data, $distribution->getKey());
            $this->assertAvailableAllocation($lockedFarm, (float) $data['percentage_occupied'], $distribution->getKey());

            $distribution->fill($data)->save();

            return $distribution->load(['crop', 'cropVariety']);
        });
    }

    public function delete(FarmCropDistribution $distribution): void
    {
        $distribution->delete();
    }

    private function assertAvailableAllocation(Farm $farm, float $requested, ?int $excludeId = null): void
    {
        $current = (float) $farm->cropDistributions()
            ->when($excludeId, fn ($query) => $query->whereKeyNot($excludeId))
            ->whereNotNull('percentage_occupied')
            ->sum('percentage_occupied');

        if (round($current + $requested, 2) > 100) {
            throw ValidationException::withMessages([
                'percentage_occupied' => sprintf(
                    'This allocation exceeds the farm area available. Up to %s%% remains unallocated.',
                    number_format(max(0, 100 - $current), 2, '.', ''),
                ),
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    private function assertVarietyIsUnique(Farm $farm, array $data, ?int $excludeId = null): void
    {
        $duplicate = $farm->cropDistributions()
            ->where('crop_metadata_id', $data['crop_metadata_id'])
            ->when(
                ! empty($data['crop_variety_metadata_id']),
                fn ($query) => $query->where('crop_variety_metadata_id', $data['crop_variety_metadata_id']),
                fn ($query) => $query->whereNull('crop_variety_metadata_id'),
            )
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                (! empty($data['crop_variety_metadata_id']) ? 'crop_variety_metadata_id' : 'crop_metadata_id') => 'This crop and variety are already recorded for the farm. Edit the existing allocation instead.',
            ]);
        }
    }
}
