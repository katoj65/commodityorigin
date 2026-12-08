<?php

namespace App\Services;

use App\Models\WeatherForecast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WeatherForecastService
{
    /**
     * Get a base query builder for weather forecasts.
     */
    public function query(): Builder
    {
        return WeatherForecast::query();
    }

    /**
     * Get every active forecast, ordered for display.
     */
    public function active(): Collection
    {
        return $this->query()->active()->get();
    }

    /**
     * Get the distinct active regions, for filtering.
     */
    public function activeRegions(): Collection
    {
        return $this->active()->pluck('region')->unique()->values();
    }

    /**
     * Match a farm's free-text location to the closest known forecast
     * region by substring. If there is no match, no outlook is shown;
     * using another region's forecast would misrepresent the farm's climate.
     */
    public function matchRegionFor(?string $location): ?string
    {
        $regions = $this->activeRegions();

        if ($regions->isEmpty()) {
            return null;
        }

        $needle = strtolower(trim((string) $location));

        if ($needle !== '') {
            foreach ($regions as $region) {
                $shortName = strtolower(trim(explode('(', $region)[0]));

                if ($shortName !== '' && str_contains($needle, $shortName)) {
                    return $region;
                }
            }
        }

        return null;
    }

    /**
     * Get the monthly planting-season outlook for a region — the
     * first-of-month forecast entries seeded for the months ahead,
     * as distinct from the near-term daily forecasts on the weather
     * directory page.
     */
    public function monthlyOutlookForRegion(string $region, int $months = 6): Collection
    {
        return $this->query()
            ->where('region', $region)
            ->where('is_active', true)
            ->where('forecast_date', '>=', now()->startOfMonth())
            ->whereDay('forecast_date', 1)
            ->orderBy('forecast_date')
            ->limit($months)
            ->get();
    }

    /**
     * Build the four-calendar-month frame used by an individual farm profile.
     * The current weather table has no verified provider/source metadata, so
     * its seeded regional values are deliberately not presented as farm
     * forecasts or observations.
     *
     * @return array<string, mixed>
     */
    public function farmProfileDashboard(?string $location): array
    {
        $firstMonth = now(config('app.timezone'))->startOfMonth();
        $months = collect(range(0, 3))->map(function (int $offset) use ($firstMonth): array {
            $month = $firstMonth->copy()->addMonthsNoOverflow($offset);

            return [
                'key' => $month->format('Y-m'),
                'month' => $month->format('F'),
                'year' => (int) $month->format('Y'),
                'forecast_date' => $month->toDateString(),
                'average_temperature_c' => null,
                'temperature_min' => null,
                'temperature_max' => null,
                'rainfall_mm' => null,
                'humidity_percentage' => null,
                'condition' => null,
                'data_type' => 'forecast',
                'source' => null,
                'updated_at' => null,
            ];
        });

        return [
            'location' => filled($location) ? $location : null,
            'source_status' => 'unavailable',
            'current_conditions' => [
                'condition' => null,
                'temperature_c' => null,
                'updated_at' => null,
                'source' => null,
            ],
            'forecast_months' => $months->all(),
            'historical_observations' => [],
        ];
    }
}
