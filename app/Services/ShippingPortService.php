<?php

namespace App\Services;

use App\Models\ShippingPort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ShippingPortService
{
    /**
     * Get a base query builder for shipping ports.
     */
    public function query(): Builder
    {
        return ShippingPort::query();
    }

    /**
     * Get every active shipping port, alphabetically ordered, optionally
     * filtered by a search term and/or region.
     *
     * @return Collection<int, ShippingPort>
     */
    public function all(?string $search = null, ?string $region = null): Collection
    {
        return ShippingPort::query()
            ->where('status', 'active')
            ->when($search, fn (Builder $query) => $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            }))
            ->when($region, fn (Builder $query) => $query->where('region', $region))
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the distinct list of regions, alphabetically ordered.
     *
     * @return array<int, string>
     */
    public function regions(): array
    {
        return ShippingPort::query()
            ->whereNotNull('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region')
            ->all();
    }

    /**
     * Get every shipping port located in a given country.
     *
     * @return Collection<int, ShippingPort>
     */
    public function forCountry(string $country): Collection
    {
        return ShippingPort::query()
            ->where('status', 'active')
            ->where('country', $country)
            ->orderBy('name')
            ->get();
    }

    /**
     * Find a shipping port by its UN/LOCODE.
     */
    public function findByCode(string $code): ?ShippingPort
    {
        return ShippingPort::query()->where('code', strtoupper($code))->first();
    }

    /**
     * Create a new shipping port.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ShippingPort
    {
        return ShippingPort::query()->create($data)->refresh();
    }

    /**
     * Update an existing shipping port.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ShippingPort $port, array $data): ShippingPort
    {
        $port->update($data);

        return $port->refresh();
    }

    /**
     * Delete a shipping port.
     */
    public function destroy(ShippingPort $port): void
    {
        $port->delete();
    }
}
