<?php

namespace App\Services;

use App\Models\CertificationMetadata;
use App\Models\CropVarietyMetadata;
use App\Models\Farm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FarmService
{
    /**
     * Get a base query builder for farms.
     */
    public function query(): Builder
    {
        return Farm::query();
    }

    /**
     * Get every farm with its creator, legacy account link, and managed farmer.
     */
    public function list(): Collection
    {
        return $this->query()
            ->with(['creator', 'legacyUser', 'farmer'])
            ->latest()
            ->get();
    }

    /**
     * Find a farm by its farm code — strictly by code, regardless of who
     * created it. Not an authorization check: a match here doesn't imply
     * the caller may act on the farm (e.g. record a collection against
     * it) — that's still enforced separately by FarmPolicy::update() when
     * the farm is actually used.
     */
    public function findByCode(string $farmCode): ?Farm
    {
        return $this->query()
            ->where('farm_code', $farmCode)
            ->first();
    }

    /**
     * Get farms created by the user, plus legacy rows still linked through
     * farms.user_id, newest first.
     */
    public function listForUser(int $userId): Collection
    {
        return $this->query()
            ->where(function (Builder $query) use ($userId): void {
                $query->where('created_by_user_id', $userId)
                    ->orWhere('user_id', $userId);
            })
            ->with(['certifications', 'cropVarieties', 'creator', 'legacyUser', 'farmer'])
            ->latest()
            ->get();
    }

    /**
     * Get the active crop variety names available for a farm.
     */
    public function activeVarietyOptions(): Collection
    {
        return CropVarietyMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->values();
    }

    /**
     * Get every active crop variety (id, name, description) — used for the
     * farm-level "Varietals" multi-select, distinct from the plain name
     * list returned by activeVarietyOptions().
     */
    public function activeVarietyMetadata(): Collection
    {
        return CropVarietyMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    /**
     * Get every active certification (id, name, description) — used for
     * the farm-level "Quality & Compliance" multi-select.
     */
    public function activeCertificationOptions(): Collection
    {
        return CertificationMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'description']);
    }

    /**
     * Create a new farm. Crop varieties are synced as a many-to-many relation;
     * legacy certification catalogue selections create pending records without
     * overwriting any existing certification status or audit data.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $administratorId): Farm
    {
        $cropVarietyIds = $data['crop_variety_ids'] ?? null;
        $certificationIds = $data['certification_ids'] ?? null;
        unset($data['crop_variety_ids'], $data['certification_ids']);

        return DB::transaction(function () use ($data, $administratorId, $cropVarietyIds, $certificationIds): Farm {
            $farm = Farm::query()->create([
                ...$data,
                'created_by_user_id' => $administratorId,
                'farm_code' => $this->generateFarmCode(),
            ]);

            if ($cropVarietyIds !== null) {
                $farm->cropVarieties()->sync($cropVarietyIds);
            }
            if ($certificationIds !== null) {
                $this->attachNewCertificationMetadata($farm, $certificationIds, $administratorId);
            }

            return $farm;
        });
    }

    /**
     * Generate a unique, human-readable farm code (e.g. FRM-2026-AB12CD) —
     * farms never accept one from the caller, so every farm gets one.
     */
    protected function generateFarmCode(): string
    {
        do {
            $code = sprintf('FRM-%d-%s', now()->year, strtoupper(Str::random(6)));
        } while (Farm::query()->where('farm_code', $code)->exists());

        return $code;
    }

    /**
     * Find a farm with explicit creator, legacy account, farmer, and agronomy relations.
     */
    public function show(Farm $farm): Farm
    {
        $farm->load([
            'creator',
            'legacyUser',
            'farmer',
            'soil',
            'climateZone',
            'cropVarieties',
            'cropDistributions.crop',
            'cropDistributions.cropVariety',
            'certifications',
            'certificationRecords.metadata',
            'certificationRecords.creator',
            'certificationRecords.document',
            'documents' => fn ($query) => $query->whereNull('farm_certification_id')->with('uploader')->latest(),
            'collections' => fn ($query) => $query->latest('collection_date'),
        ]);

        return $farm;
    }

    /**
     * Update farm details and crop varieties. Legacy certification catalogue
     * IDs only attach previously unrecorded certifications; managed records
     * are changed through their dedicated workflow.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Farm $farm, array $data, ?int $administratorId = null): Farm
    {
        $cropVarietyIds = $data['crop_variety_ids'] ?? null;
        $certificationIds = $data['certification_ids'] ?? null;
        unset($data['crop_variety_ids'], $data['certification_ids']);

        return DB::transaction(function () use ($farm, $data, $cropVarietyIds, $certificationIds, $administratorId): Farm {
            $farm->update($data);

            if ($cropVarietyIds !== null) {
                $farm->cropVarieties()->sync($cropVarietyIds);
            }
            if ($certificationIds !== null) {
                $this->attachNewCertificationMetadata($farm, $certificationIds, $administratorId);
            }

            return $farm;
        });
    }

    /** Attach legacy catalogue selections without overwriting certification records or status. */
    private function attachNewCertificationMetadata(Farm $farm, array $certificationIds, ?int $administratorId): void
    {
        $certificationIds = collect($certificationIds)->map(fn ($id) => (int) $id)->unique()->values();
        $existingIds = DB::table('farm_certifications')->where('farm_id', $farm->id)
            ->whereIn('certification_metadata_id', $certificationIds)->pluck('certification_metadata_id')->map(fn ($id) => (int) $id);

        $metadata = CertificationMetadata::query()->whereIn('id', $certificationIds)->whereNotIn('id', $existingIds)->get(['id', 'name']);

        foreach ($metadata as $certification) {
            $farm->certifications()->attach($certification->id, [
                'certification_name' => $certification->name,
                'status' => 'pending',
                'created_by_user_id' => $administratorId,
            ]);
        }
    }

    /** Archive a farm without deleting its related collection and traceability history. */
    public function archive(Farm $farm): Farm
    {
        $farm->forceFill(['archived_at' => now()])->save();

        return $farm;
    }

    /** Restore an archived farm without changing its previous active/inactive status. */
    public function restore(Farm $farm): Farm
    {
        $farm->forceFill(['archived_at' => null])->save();

        return $farm;
    }
}
