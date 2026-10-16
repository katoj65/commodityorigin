<?php

namespace App\Services;

use App\Models\LogisticsCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LogisticsCompanyService
{
    /**
     * Get a base query builder for logistics companies.
     */
    public function query(): Builder
    {
        return LogisticsCompany::query();
    }

    /**
     * Get every active logistics company, ordered by rating (highest
     * first) then alphabetically, optionally filtered by a search term.
     *
     * @return Collection<int, LogisticsCompany>
     */
    public function all(?string $search = null): Collection
    {
        return LogisticsCompany::query()
            ->where('status', 'active')
            ->when($search, fn (Builder $query) => $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('coverage_area', 'like', "%{$search}%");
            }))
            ->orderByDesc('rating')
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new logistics company.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): LogisticsCompany
    {
        return LogisticsCompany::query()->create($data)->refresh();
    }

    /**
     * Update an existing logistics company.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(LogisticsCompany $company, array $data): LogisticsCompany
    {
        $company->update($data);

        return $company->refresh();
    }

    /**
     * Delete a logistics company.
     */
    public function destroy(LogisticsCompany $company): void
    {
        $company->delete();
    }
}
