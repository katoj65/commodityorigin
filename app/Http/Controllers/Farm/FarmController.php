<?php

namespace App\Http\Controllers\Farm;

use App\Helpers\ExcelImportHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClimateZoneMetadataResource;
use App\Http\Resources\CropMetadataResource;
use App\Http\Resources\FarmCollectionResource;
use App\Http\Resources\FarmCertificationResource;
use App\Http\Resources\FarmCropDistributionResource;
use App\Http\Resources\FarmDocumentResource;
use App\Http\Resources\FarmResource;
use App\Http\Resources\FarmSoilProfileResource;
use App\Http\Resources\FarmSustainabilityMetricResource;
use App\Http\Resources\FarmSustainabilityPracticeResource;
use App\Http\Resources\SoilMetadataResource;
use App\Http\Resources\UserFarmOwnershipResource;
use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Farm;
use App\Models\FarmCropDistribution;
use App\Models\CropMetadata;
use App\Models\FarmCollection;
use App\Models\FarmCertification;
use App\Models\FarmDocument;
use App\Models\FarmSoilProfile;
use App\Models\FarmSustainabilityMetric;
use App\Models\FarmSustainabilityPractice;
use App\Models\Farmer;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\SoilProfileMetadata;
use App\Models\SustainabilityPracticesMetadata;
use App\Models\UserFarmOwnership;
use App\Services\ClimateZoneMetadataService;
use App\Services\FarmCollectionService;
use App\Services\FarmCertificationService;
use App\Services\FarmCropDistributionService;
use App\Services\FarmDocumentService;
use App\Services\FarmService;
use App\Services\FarmSoilProfileService;
use App\Services\FarmSustainabilityMetricService;
use App\Services\FarmSustainabilityPracticeService;
use App\Services\SoilMetadataService;
use App\Services\WeatherForecastService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FarmController extends Controller
{
    public function __construct(
        private readonly FarmService $farms,
        private readonly WeatherForecastService $weather,
        private readonly FarmDocumentService $documents,
        private readonly SoilMetadataService $soils,
        private readonly ClimateZoneMetadataService $climateZones,
        private readonly FarmCollectionService $collections,
        private readonly FarmSustainabilityPracticeService $sustainabilityPractices,
        private readonly FarmSoilProfileService $soilProfiles,
        private readonly FarmSustainabilityMetricService $sustainabilityMetrics,
        private readonly FarmCropDistributionService $cropDistributions,
        private readonly FarmCertificationService $farmCertifications,
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Farm::class);

        return Inertia::render('Farm/FamsPage', [
            'farms' => FarmResource::collection($this->farms->list())->resolve(),
        ]);
    }

    /** Display the farm directory for authorized administrators. */
    public function myFarms(Request $request): Response
    {
        Gate::authorize('viewAny', Farm::class);

        $farms = $this->farms->list();
        $canCreateFarm = Gate::allows('create', Farm::class);

        return Inertia::render('Farm/MyFarms', [
            'farms' => $this->farmSummaries($farms),
            'farmers' => $canCreateFarm ? Farmer::query()
                ->where('status', 'active')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'farmer_number', 'first_name', 'middle_name', 'last_name', 'district'])
                ->map(fn (Farmer $farmer): array => [
                    'id' => $farmer->id,
                    'farmer_number' => $farmer->farmer_number,
                    'full_name' => trim(collect([$farmer->first_name, $farmer->middle_name, $farmer->last_name])->filter()->implode(' ')),
                    'district' => $farmer->district,
                ])
                ->values() : [],
            'varietyOptions' => $this->farms->activeVarietyOptions(),
            'soilTypeOptions' => SoilMetadataResource::collection($this->soils->active())->resolve(),
            'climaticZoneOptions' => ClimateZoneMetadataResource::collection($this->climateZones->active())->resolve(),
            'canCreateFarm' => $canCreateFarm,
        ]);
    }

    /**
     * Enrich each of this user's farms with its real custody-pipeline
     * volumes, latest collection, and primary owner, computed here for a
     * whole list of farms in grouped queries rather than per-row.
     *
     * @param  \Illuminate\Support\Collection<int, Farm>  $farms
     */
    private function farmSummaries($farms): array
    {
        $farmIds = $farms->pluck('id');

        $collections = FarmCollection::query()->whereIn('farm_id', $farmIds)->get();
        $collectionsByFarm = $collections->groupBy('farm_id');
        $collectionFarmMap = $collections->pluck('farm_id', 'id');

        $batchLinks = BatchFarmCollection::query()
            ->whereIn('farm_collection_id', $collections->pluck('id'))
            ->get();
        $batchIdsByFarm = [];
        foreach ($batchLinks as $link) {
            $farmId = $collectionFarmMap[$link->farm_collection_id] ?? null;
            if ($farmId) {
                $batchIdsByFarm[$farmId][] = $link->batch_id;
            }
        }
        $allBatchIds = $batchLinks->pluck('batch_id')->unique();
        $batches = Batch::query()->whereIn('id', $allBatchIds)->get()->keyBy('id');

        $lotLinks = LotBatch::query()->whereIn('batch_id', $allBatchIds)->get();
        $lotIdsByBatch = $lotLinks->groupBy('batch_id')->map(fn ($g) => $g->pluck('lot_id')->unique());
        $allLotIds = $lotLinks->pluck('lot_id')->unique();
        $lots = Lot::query()->whereIn('id', $allLotIds)->get()->keyBy('id');

        $tokenisedRows = Lot::query()
            ->join('blockchains', 'blockchains.lot_id', '=', 'lots.id')
            ->whereIn('lots.id', $allLotIds)
            ->select('lots.id', 'lots.net_weight_kg')
            ->get()
            ->keyBy('id');

        $owners = UserFarmOwnership::query()
            ->whereIn('farm_id', $farmIds)
            ->with('user')
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('farm_id');

        return $farms->map(function (Farm $farm) use (
            $collectionsByFarm, $batchIdsByFarm, $batches, $lotIdsByBatch, $lots, $tokenisedRows, $owners
        ): array {
            $farmCollections = $collectionsByFarm->get($farm->id, collect());
            $kgCollections = $farmCollections->where('unit', 'kg');

            $farmBatchIds = collect($batchIdsByFarm[$farm->id] ?? [])->unique();
            $farmBatches = $farmBatchIds->map(fn ($id) => $batches->get($id))->filter();

            $farmLotIds = $farmBatchIds->flatMap(fn ($id) => $lotIdsByBatch->get($id, collect()))->unique();
            $farmLots = $farmLotIds->map(fn ($id) => $lots->get($id))->filter();

            $farmTokenisedRows = $farmLotIds->map(fn ($id) => $tokenisedRows->get($id))->filter();

            $stages = [
                'collections' => ['records' => $kgCollections->count(), 'volume_kg' => (float) $kgCollections->sum('quantity')],
                'batches' => ['records' => $farmBatches->count(), 'volume_kg' => (float) $farmBatches->sum('weight')],
                'lots' => ['records' => $farmLots->count(), 'volume_kg' => (float) $farmLots->sum('net_weight_kg')],
                'tokenised' => ['records' => $farmTokenisedRows->count(), 'volume_kg' => (float) $farmTokenisedRows->sum('net_weight_kg')],
            ];
            $stagesDone = collect($stages)->filter(fn ($s) => $s['records'] > 0)->count();

            $latest = $farmCollections->sortByDesc('collection_date')->first();
            $owner = $owners->get($farm->id)?->first();

            return array_merge(FarmResource::make($farm)->resolve(), [
                'pipeline' => $stages,
                'pipelineStagesDone' => $stagesDone,
                'latestCollection' => $latest ? [
                    'collection_code' => $latest->collection_code,
                    'collection_date' => optional($latest->collection_date)->toDateString(),
                    'quantity' => (float) $latest->quantity,
                    'unit' => $latest->unit,
                    'status' => $latest->status,
                ] : null,
                'legacyOwner' => $owner
                    ? UserFarmOwnershipResource::make($owner)->resolve()
                    : null,
            ]);
        })->values()->all();
    }

    /**
     * Look up a farm strictly by its farm code — no ownership scoping —
     * used by the administrator collection form to resolve a farm id.
     * Directory authorization is checked before returning any farm data.
     */
    public function findByCode(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Farm::class);

        $validated = $request->validate([
            'farm_code' => ['required', 'string', 'max:255'],
        ]);

        $farm = $this->farms->findByCode($validated['farm_code']);

        if (! $farm) {
            return response()->json(['message' => 'No farm with that code was found.'], 404);
        }

        return response()->json([
            'id' => $farm->id,
            'name' => $farm->name,
            'farm_code' => $farm->farm_code,
        ]);
    }

    /** Store a farm linked to an existing managed farmer record. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Farm::class);

        $validated = $request->validate([
            'farmer_id' => ['required', 'integer', Rule::exists('farmers', 'id')->where('status', 'active')],
            'name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'region' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'county' => ['required', 'string', 'max:255'],
            'subcounty' => ['required', 'string', 'max:255'],
            'parish' => ['required', 'string', 'max:255'],
            'village' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'elevation' => ['required', 'numeric'],
            'total_area' => ['required', 'numeric', 'min:0'],
            'coffee_area' => ['required', 'numeric', 'min:0'],
            'coffee_type' => ['required', 'string', 'max:100'],
            'tel' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'soil_metadata_id' => ['nullable', 'integer', Rule::exists('soil_metadata', 'id')->where('is_active', true)],
            'climate_zone_metadata_id' => ['nullable', 'integer', Rule::exists('climate_zone_metadata', 'id')->where('is_active', true)],
            'water_conservation_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'carbon_sequestration' => ['nullable', 'numeric', 'min:0'],
            'soil_health_index' => ['nullable', 'numeric', 'between:0,5'],
            'soil_type' => ['nullable', 'string', 'max:150'],
            ...$this->climateValidationRules(),
            'crop_variety_ids' => ['nullable', 'array'],
            'crop_variety_ids.*' => ['integer', 'exists:crop_variety_metadata,id'],
            'certification_ids' => ['nullable', 'array'],
            'certification_ids.*' => ['integer', 'exists:certification_metadata,id'],
        ]);

        $this->assertClimateTemperatureRange($validated);

        $this->farms->create([
            ...$validated,
        ], $request->user()->id);

        return back()->with('success', 'Farm added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Farm $farm): Response
    {
        Gate::authorize('view', $farm);

        $farm = $this->farms->show($farm);

        $hasUnallocatedCropRecords = $farm->cropDistributions->contains(fn (FarmCropDistribution $distribution): bool => $distribution->percentage_occupied === null);
        $allocatedCropPercentage = round((float) $farm->cropDistributions->sum('percentage_occupied'), 2);

        $weatherLocation = collect([
            $farm->village,
            $farm->district,
            $farm->region,
            $farm->country,
        ])->filter()->implode(', ');
        $weatherDashboard = $this->weather->farmProfileDashboard($weatherLocation);

        return Inertia::render('Farm/FarmProfile', [
            'farm' => FarmResource::make($farm)->resolve(),
            'certificationRecords' => FarmCertificationResource::collection($farm->certificationRecords)->resolve(),
            'cropDistributions' => FarmCropDistributionResource::collection($farm->cropDistributions)->resolve(),
            'cropOptions' => CropMetadataResource::collection(CropMetadata::query()
                ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get())->resolve(),
            'cropDistributionSummary' => [
                'allocated_percentage' => $allocatedCropPercentage,
                'unallocated_percentage' => $hasUnallocatedCropRecords ? null : round(max(0, 100 - $allocatedCropPercentage), 2),
                'has_unallocated_records' => $hasUnallocatedCropRecords,
                'total_area_ha' => $farm->total_area !== null ? (float) $farm->total_area : null,
            ],
            'owners' => UserFarmOwnershipResource::collection(
                UserFarmOwnership::query()
                    ->where('farm_id', $farm->id)
                    ->with('user')
                    ->orderByDesc('is_primary')
                    ->orderByDesc('created_at')
                    ->get()
            )->resolve(),
            'canEdit' => Gate::allows('update', $farm),
            'canRestore' => Gate::allows('restore', $farm),
            'varietyOptions' => $this->farms->activeVarietyOptions(),
            'cropVarietyOptions' => $this->farms->activeVarietyMetadata(),
            'certificationOptions' => $this->farms->activeCertificationOptions(),
            'soilTypeOptions' => SoilMetadataResource::collection($this->soils->active())->resolve(),
            'climaticZoneOptions' => ClimateZoneMetadataResource::collection($this->climateZones->active())->resolve(),
            'harvestSeasonOptions' => $this->collections->harvestSeasonOptions(),
            'weatherDashboard' => $weatherDashboard,
            'documents' => FarmDocumentResource::collection($farm->documents)->resolve(),
            'collections' => FarmCollectionResource::collection($farm->collections)->resolve(),
            'collectionUnitOptions' => $this->collections->unitOptions(),
            'collectionPaymentStatusOptions' => $this->collections->paymentStatusOptions(),
            'collectionImportResult' => session('collection_import_result'),
            'sustainabilityPractices' => FarmSustainabilityPracticeResource::collection($this->sustainabilityPractices->forFarm($farm))->resolve(),
            'sustainabilityMetrics' => FarmSustainabilityMetricResource::collection($this->sustainabilityMetrics->forFarm($farm))->resolve(),
            'sustainabilityPracticeOptions' => SustainabilityPracticesMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (SustainabilityPracticesMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'soilProfiles' => FarmSoilProfileResource::collection($this->soilProfiles->forFarm($farm))->resolve(),
            'soilProfileOptions' => SoilProfileMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (SoilProfileMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
        ]);
    }

    /**
     * Update the specified resource in storage. Administrators only. Covers every
     * editable farm field (identity, address, geolocation, size) in one
     * form — see AddFarmDialog.vue / the Edit Farm dialog on FarmProfile.
     */
    public function update(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'county' => ['nullable', 'string', 'max:255'],
            'subcounty' => ['nullable', 'string', 'max:255'],
            'parish' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'elevation' => ['nullable', 'numeric'],
            'total_area' => ['nullable', 'numeric', 'min:0'],
            'coffee_area' => ['nullable', 'numeric', 'min:0'],
            'coffee_type' => ['nullable', 'string', 'max:100'],
            'tel' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'crop_variety_ids' => ['nullable', 'array'],
            'crop_variety_ids.*' => ['integer', 'exists:crop_variety_metadata,id'],
            'certification_ids' => ['nullable', 'array'],
            'certification_ids.*' => ['integer', 'exists:certification_metadata,id'],
        ]);

        $this->assertClimateTemperatureRange($validated);

        $this->farms->update($farm, $validated, $request->user()->id);

        return back()->with('success', 'Farm updated successfully.');
    }

    /** Create a crop allocation for an authorised administrator. */
    public function storeCropDistribution(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'crop_metadata_id' => ['required', 'integer', Rule::exists('crop_metadata', 'id')->where('is_active', true)],
            'crop_variety_metadata_id' => ['nullable', 'integer', Rule::exists('crop_variety_metadata', 'id')->where('is_active', true)],
            'percentage_occupied' => ['required', 'numeric', 'gt:0', 'lte:100', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated = $this->normalizeCropDistribution($validated);

        $this->cropDistributions->create($farm, $validated, $request->user()->id);

        return back()->with('success', 'Crop distribution added successfully.');
    }

    /** Update only a crop allocation belonging to the selected farm. */
    public function updateCropDistribution(Request $request, Farm $farm, int $distribution): RedirectResponse
    {
        Gate::authorize('update', $farm);
        $cropDistribution = $farm->cropDistributions()->findOrFail($distribution);

        $validated = $request->validate([
            'crop_metadata_id' => ['required', 'integer', Rule::exists('crop_metadata', 'id')->where('is_active', true)],
            'crop_variety_metadata_id' => ['nullable', 'integer', Rule::exists('crop_variety_metadata', 'id')->where('is_active', true)],
            'percentage_occupied' => ['required', 'numeric', 'gt:0', 'lte:100', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated = $this->normalizeCropDistribution($validated);

        $this->cropDistributions->update($farm, $cropDistribution, $validated);

        return back()->with('success', 'Crop distribution updated successfully.');
    }

    /** Add the trusted crop name and enforce coffee-specific catalogue varieties. */
    private function normalizeCropDistribution(array $validated): array
    {
        $crop = CropMetadata::query()->whereKey($validated['crop_metadata_id'])->where('is_active', true)->firstOrFail();
        $varietyId = $validated['crop_variety_metadata_id'] ?? null;

        if ($crop->slug === 'coffee' && ! $varietyId) {
            throw ValidationException::withMessages(['crop_variety_metadata_id' => 'Select the coffee variety.']);
        }

        if ($crop->slug !== 'coffee' && $varietyId) {
            throw ValidationException::withMessages(['crop_variety_metadata_id' => 'Crop varieties are currently defined only for coffee.']);
        }

        $validated['crop_name'] = $crop->name;

        return $validated;
    }

    /** Remove only the farm allocation; the catalogue variety is untouched. */
    public function destroyCropDistribution(Farm $farm, int $distribution): RedirectResponse
    {
        Gate::authorize('update', $farm);
        $cropDistribution = $farm->cropDistributions()->findOrFail($distribution);
        $this->cropDistributions->delete($cropDistribution);

        return back()->with('success', 'Crop distribution removed successfully.');
    }

    /** Save a farm's climate record and optional soil assessment atomically. */
    public function updateAgroEcologicalMetrics(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'soil_metadata_id' => ['nullable', 'integer', Rule::exists('soil_metadata', 'id')->where('is_active', true)],
            'climate_zone_metadata_id' => ['nullable', 'integer', Rule::exists('climate_zone_metadata', 'id')->where('is_active', true)],
            'soil_profile_id' => ['nullable', 'integer', Rule::exists('farm_soil_profiles', 'id')->where('farm_id', $farm->id)],
            'item' => ['nullable', 'string', Rule::exists('soil_profile_metadata', 'slug')->where('is_active', true)],
            ...$this->climateValidationRules(),
            'soil_ph' => ['nullable', 'numeric', 'between:0,14'],
            'drainage' => ['nullable', 'string', 'max:100'],
            'fertility_classification' => ['nullable', 'string', 'max:100'],
            'organic_matter_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'soil_data_source' => ['nullable', 'string', 'max:255'],
            'soil_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assertClimateTemperatureRange($validated);

        $soilData = [
            'item' => $validated['item'] ?? null,
            'description' => $validated['soil_notes'] ?? null,
            'soil_ph' => $validated['soil_ph'] ?? null,
            'drainage' => $validated['drainage'] ?? null,
            'fertility_classification' => $validated['fertility_classification'] ?? null,
            'organic_matter_percentage' => $validated['organic_matter_percentage'] ?? null,
            'data_source' => $validated['soil_data_source'] ?? null,
        ];
        $hasSoilAssessment = collect($soilData)->contains(fn ($value): bool => $value !== null && $value !== '');

        if (($hasSoilAssessment || ! empty($validated['soil_profile_id'])) && empty($validated['item'])) {
            throw ValidationException::withMessages(['item' => 'Select a soil texture to save this soil assessment.']);
        }

        DB::transaction(function () use ($farm, $validated, $soilData, $hasSoilAssessment, $request): void {
            $farmFields = [
                'soil_metadata_id', 'climate_zone_metadata_id', 'annual_rainfall_mm',
                'average_temperature_c', 'minimum_temperature_c', 'maximum_temperature_c',
                'relative_humidity_percent', 'climate_reference_year', 'climate_data_source', 'climate_notes',
            ];
            $farm->fill(array_intersect_key($validated, array_flip($farmFields)))->save();

            if (! empty($validated['soil_profile_id'])) {
                $profile = $farm->soilProfiles()->findOrFail($validated['soil_profile_id']);
                $this->soilProfiles->update($profile, $soilData);
            } elseif ($hasSoilAssessment) {
                $this->soilProfiles->store($farm, $soilData, $request->user()->id);
            }
        });

        return back()->with('success', 'Agro-ecological metrics saved successfully.');
    }

    /** Clear the farm's current climate record without affecting soil history. */
    public function destroyClimateMetrics(Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        DB::transaction(function () use ($farm): void {
            $farm->forceFill([
                'climate_zone_metadata_id' => null,
                'annual_rainfall_mm' => null,
                'average_temperature_c' => null,
                'minimum_temperature_c' => null,
                'maximum_temperature_c' => null,
                'relative_humidity_percent' => null,
                'climate_reference_year' => null,
                'climate_data_source' => null,
                'climate_notes' => null,
            ])->save();
        });

        return back()->with('success', 'Climate metrics removed. Soil assessment history was preserved.');
    }


    /** Record a new coffee collection against this farm. Administrators only. */
    public function storeCollection(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('create', [FarmCollection::class, $farm]);

        $inventory = $request->user()->inventory;
        $isInventoryEntry = $request->routeIs('inventory.collections.store');
        abort_if($isInventoryEntry && ! $inventory?->isActive(), 403, 'Activate your inventory before adding a collection.');

        $validated = $request->validate($this->collectionValidationRules());

        $this->collections->create([
            ...$validated,
            'farm_id' => $farm->id,
            'user_id' => $request->user()->id,
            'inventory_id' => $inventory?->isActive() ? $inventory->id : null,
        ]);

        return $isInventoryEntry
            ? redirect()->route('inventory.index')->with('success', 'Collection added to your inventory.')
            : back()->with('success', 'Collection recorded successfully.');
    }

    /**
     * Bulk-record coffee collections from an uploaded spreadsheet. Administrators only.
     */
    public function importCollections(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $rows = ExcelImportHelper::readRows($request->file('file'));

        if ($rows === []) {
            return back()->with('error', 'The file has no data rows to import.');
        }

        $inventory = $request->user()->inventory;
        $result = $this->collections->importRows(
            $farm,
            $rows,
            $request->user()->id,
            $inventory?->isActive() ? $inventory->id : null,
        );

        session()->flash('collection_import_result', $result);

        if ($result['imported'] === 0) {
            return back()->with('error', 'No collections were imported — every row had errors.');
        }

        $message = $result['imported'].' collection'.($result['imported'] === 1 ? '' : 's').' imported successfully.';
        if ($result['errors'] !== []) {
            $message .= ' '.count($result['errors']).' row(s) were skipped due to errors.';
        }

        return back()->with('success', $message);
    }

    /**
     * Update an existing coffee collection. Administrators only.
     */
    public function updateCollection(Request $request, Farm $farm, FarmCollection $collection): RedirectResponse
    {
        abort_unless($collection->farm_id === $farm->id, 404);
        Gate::authorize('update', $collection);

        $validated = $request->validate($this->collectionValidationRules());

        $this->collections->update($collection, $validated);

        return back()->with('success', 'Collection updated successfully.');
    }

    /**
     * Delete a coffee collection. Administrators only.
     */
    public function destroyCollection(Request $request, Farm $farm, FarmCollection $collection): RedirectResponse
    {
        abort_unless($collection->farm_id === $farm->id, 404);
        Gate::authorize('delete', $collection);

        $this->collections->delete($collection);

        return back()->with('success', 'Collection deleted successfully.');
    }

    /**
     * Validation rules shared by storeCollection() and updateCollection().
     *
     * @return array<string, array<int, mixed>>
     */
    private function collectionValidationRules(): array
    {
        $unitOptions = $this->collections->unitOptions();
        $paymentStatusOptions = $this->collections->paymentStatusOptions();

        return [
            'collection_date' => ['required', 'date', 'before_or_equal:today'],
            'coffee_type' => ['required', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:255'],
            'harvest_season' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['nullable', 'string', 'max:20', Rule::in($unitOptions)],
            'initial_moisture' => ['nullable', 'numeric', 'between:0,100'],
            'initial_defects' => ['nullable', 'numeric', 'min:0'],
            'initial_grade' => ['nullable', 'string', 'max:100'],
            'initial_quality_score' => ['nullable', 'numeric', 'between:0,100'],
            'collection_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'payment_status' => ['nullable', 'string', 'max:50', Rule::in($paymentStatusOptions)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Upload a document against this farm. Administrators only.
     */
    public function storeDocument(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $documentTypeOptions = $this->documents->documentTypeOptions()->all();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'document_type' => ['nullable', 'string', 'max:255', Rule::in($documentTypeOptions)],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx', 'max:10240'],
        ]);

        $this->documents->store($farm, $request->file('document'), $validated, $request->user()->id);

        return back()->with('success', 'Document uploaded successfully.');
    }

    /**
     * Delete a document uploaded against this farm. Administrators only.
     */
    public function destroyDocument(Farm $farm, FarmDocument $document): RedirectResponse
    {
        Gate::authorize('update', $farm);

        abort_unless($document->farm_id === $farm->id, 404);
        abort_if($document->farm_certification_id !== null, 409, 'Manage certification attachments from the certification record.');

        $this->documents->delete($document);

        return back()->with('success', 'Document deleted successfully.');
    }

    /** Create a certification record and optionally attach its private certificate document. */
    public function storeCertification(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);
        $validated = $this->validateCertification($request);
        $file = $request->file('document');
        unset($validated['document']);

        $this->farmCertifications->create($farm, $validated, $request->user()->id, $file);

        return back()->with('success', 'Certification recorded successfully.');
    }

    /** Update one certification record belonging to this farm. */
    public function updateCertification(Request $request, Farm $farm, int $certification): RedirectResponse
    {
        Gate::authorize('update', $farm);
        $record = $farm->certificationRecords()->findOrFail($certification);
        $validated = $this->validateCertification($request);
        $file = $request->file('document');
        unset($validated['document']);

        $this->farmCertifications->update($record, $validated, $file, $request->user()->id);

        return back()->with('success', 'Certification updated successfully.');
    }

    /** Delete a farm certification and its linked document using retention conventions. */
    public function destroyCertification(Farm $farm, int $certification): RedirectResponse
    {
        Gate::authorize('update', $farm);
        $record = $farm->certificationRecords()->findOrFail($certification);
        $this->farmCertifications->delete($record);

        return back()->with('success', 'Certification removed successfully.');
    }

    /** Serve an attached private certificate only to an administrator who can view this farm. */
    public function downloadCertificationDocument(Farm $farm, int $certification)
    {
        Gate::authorize('view', $farm);
        $record = $farm->certificationRecords()->with('document')->findOrFail($certification);
        $document = $record->document;

        abort_unless($document && Storage::disk($document->storage_disk ?: 'public')->exists($document->file_path), 404);

        return Storage::disk($document->storage_disk ?: 'public')->download(
            $document->file_path,
            $document->original_name,
            ['Content-Type' => $document->mime_type ?: 'application/octet-stream'],
        );
    }

    /** @return array<string, mixed> */
    private function validateCertification(Request $request): array
    {
        $validated = $request->validate([
            'certification_name' => ['required', 'string', 'max:255'],
            'certification_type' => ['nullable', 'string', 'max:100'],
            'certificate_number' => ['nullable', 'string', 'max:120'],
            'issuing_body' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'pending', 'suspended', 'expired', 'revoked'])],
            'scope' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if (! empty($validated['issue_date']) && ! empty($validated['expiry_date'])
            && Carbon::parse($validated['issue_date'])->startOfDay()->gt(Carbon::parse($validated['expiry_date'])->startOfDay())) {
            throw ValidationException::withMessages([
                'expiry_date' => 'The expiry date must be on or after the issue date.',
            ]);
        }

        return $validated;
    }

    /**
     * Record a sustainability practice against this farm. Administrators only.
     */
    public function storeSustainabilityPractice(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'practice' => [
                'required',
                'string',
                Rule::exists('sustainability_practices_metadata', 'slug')->where('is_active', true),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->sustainabilityPractices->store($farm, $validated['practice'], $validated['description'] ?? null, $request->user()->id);

        return back()->with('success', 'Sustainability practice recorded.');
    }

    /**
     * Remove a sustainability practice recorded against this farm.
     * Administrators only.
     */
    public function destroySustainabilityPractice(Farm $farm, FarmSustainabilityPractice $practice): RedirectResponse
    {
        Gate::authorize('update', $farm);
        abort_unless((int) $practice->farm_id === (int) $farm->id, 404);

        $this->sustainabilityPractices->delete($practice);

        return back()->with('success', 'Sustainability practice removed.');
    }

    /** Record a dated farm sustainability metric. Administrators only. */
    public function storeSustainabilityMetric(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate($this->sustainabilityMetricValidationRules());
        $this->sustainabilityMetrics->store($farm, $validated, $request->user()->id);

        return back()->with('success', 'Sustainability metric recorded.');
    }

    /** Update a metric only through its owning farm. Administrators only. */
    public function updateSustainabilityMetric(Request $request, Farm $farm, FarmSustainabilityMetric $metric): RedirectResponse
    {
        Gate::authorize('update', $farm);
        abort_unless((int) $metric->farm_id === (int) $farm->id, 404);

        $validated = $request->validate($this->sustainabilityMetricValidationRules());
        $this->sustainabilityMetrics->update($metric, $validated);

        return back()->with('success', 'Sustainability metric updated.');
    }

    /** Delete a metric only through its owning farm. Administrators only. */
    public function destroySustainabilityMetric(Farm $farm, FarmSustainabilityMetric $metric): RedirectResponse
    {
        Gate::authorize('update', $farm);
        abort_unless((int) $metric->farm_id === (int) $farm->id, 404);

        $this->sustainabilityMetrics->delete($metric);

        return back()->with('success', 'Sustainability metric removed.');
    }

    /** @return array<string, array<int, mixed>> */
    private function sustainabilityMetricValidationRules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(['water_conservation', 'carbon_sequestration', 'soil_health'])],
            'metric_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'measured_value' => ['nullable', 'numeric', 'decimal:0,4', 'between:-9999999999.9999,9999999999.9999'],
            'unit' => ['nullable', 'string', 'max:50'],
            'observation_date' => ['nullable', 'date'],
            'assessment_method' => ['nullable', 'string', 'max:255'],
            'data_source' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Record a soil profile entry against this farm. Administrators only.
     */
    public function storeSoilProfile(Request $request, Farm $farm): RedirectResponse
    {
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'item' => [
                'required',
                'string',
                Rule::exists('soil_profile_metadata', 'slug')->where('is_active', true),
            ],
            ...$this->soilProfileValidationRules(),
        ]);

        $this->soilProfiles->store($farm, $validated, $request->user()->id);

        return back()->with('success', 'Soil profile entry recorded.');
    }

    /** Update a recorded soil assessment. Administrators only. */
    public function updateSoilProfile(Request $request, Farm $farm, FarmSoilProfile $profile): RedirectResponse
    {
        Gate::authorize('update', $farm);
        abort_unless((int) $profile->farm_id === (int) $farm->id, 404);

        $validated = $request->validate([
            'item' => [
                'required',
                'string',
                Rule::exists('soil_profile_metadata', 'slug')->where('is_active', true),
            ],
            ...$this->soilProfileValidationRules(),
        ]);

        $this->soilProfiles->update($profile, $validated);

        return back()->with('success', 'Soil profile entry updated.');
    }

    /** @return array<string, array<int, mixed>> */
    private function soilProfileValidationRules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:1000'],
            'soil_ph' => ['nullable', 'numeric', 'between:0,14'],
            'drainage' => ['nullable', 'string', 'max:100'],
            'fertility_classification' => ['nullable', 'string', 'max:100'],
            'organic_matter_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'data_source' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function climateValidationRules(): array
    {
        return [
            'annual_rainfall_mm' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'average_temperature_c' => ['nullable', 'numeric', 'between:-90,70'],
            'minimum_temperature_c' => ['nullable', 'numeric', 'between:-90,70'],
            'maximum_temperature_c' => ['nullable', 'numeric', 'between:-90,70'],
            'relative_humidity_percent' => ['nullable', 'numeric', 'between:0,100'],
            'climate_reference_year' => ['nullable', 'integer', 'between:1900,2100'],
            'climate_data_source' => ['nullable', 'string', 'max:255'],
            'climate_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @param array<string, mixed> $data */
    private function assertClimateTemperatureRange(array $data): void
    {
        $minimum = $data['minimum_temperature_c'] ?? null;
        $average = $data['average_temperature_c'] ?? null;
        $maximum = $data['maximum_temperature_c'] ?? null;

        if ($minimum !== null && $maximum !== null && (float) $minimum > (float) $maximum) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'minimum_temperature_c' => 'Minimum temperature must not exceed maximum temperature.',
            ]);
        }

        if (($minimum !== null && $average !== null && (float) $average < (float) $minimum)
            || ($average !== null && $maximum !== null && (float) $average > (float) $maximum)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'average_temperature_c' => 'Average temperature must fall between the minimum and maximum temperatures.',
            ]);
        }
    }

    /**
     * Remove a soil profile entry recorded against this farm. Administrators only.
     */
    public function destroySoilProfile(Farm $farm, FarmSoilProfile $profile): RedirectResponse
    {
        Gate::authorize('update', $farm);
        abort_unless((int) $profile->farm_id === (int) $farm->id, 404);

        $this->soilProfiles->delete($profile);

        return back()->with('success', 'Soil profile entry removed.');
    }

    /**
     * Archive the farm while retaining its collection and traceability history.
     */
    public function destroy(Farm $farm): RedirectResponse
    {
        Gate::authorize('delete', $farm);

        $this->farms->archive($farm);

        $response = $farm->farmer_id
            ? redirect()->route('farmer.show', $farm->farmer_id)
            : redirect()->route('farm.index');

        return $response->with('success', 'Farm archived. Its collection and traceability history has been preserved.');
    }

    public function restore(Farm $farm): RedirectResponse
    {
        Gate::authorize('restore', $farm);

        $this->farms->restore($farm);

        return back()->with('success', 'Farm restored. Its previous active/inactive status and history have been preserved.');
    }
}



