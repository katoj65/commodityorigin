<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Resources\FarmerResource;
use App\Http\Resources\FarmResource;
use App\Http\Resources\ClimateZoneMetadataResource;
use App\Http\Resources\SoilMetadataResource;
use App\Helpers\ExcelImportHelper;
use App\Helpers\FarmerImportHelper;
use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\Cooperative;
use App\Models\EscrowAccount;
use App\Models\Farm;
use App\Models\ClimateZoneMetadata;
use App\Models\SoilMetadata;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\Market;
use App\Models\RoleMetadata;
use App\Services\FarmerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FarmerController extends Controller
{
    public function __construct(private readonly FarmerService $farmers)
    {
    }

    /** Display the administrator-managed farmer directory. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Farmer::class);

        $user = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        // Include farms created by this administrator and historical rows
        // still associated through farms.user_id. That legacy field remains
        // unchanged until its historical meaning is reconciled.
        $farms = $this->farmsForUser($user->id)
            ->latest()
            ->paginate(5)
            ->withQueryString();

        // KPI strip — derived from ALL of this user's farms (not just the
        // current page of the table above) plus the farm collections
        // recorded against them. FarmCollection.status is the
        // batched/unbatched lifecycle flag set in BatchService::attach()
        // ('pending' = still available stock, 'batched' = already
        // consumed into a batch), which is what "available" means here.
        $ownedFarmIds = $this->farmsForUser($user->id)->select('id');
        $farmStats = $this->farmsForUser($user->id)
            ->selectRaw('COUNT(*) as farm_count')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_farm_count")
            ->selectRaw('SUM(CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL THEN 1 ELSE 0 END) as gps_mapped_farm_count')
            ->selectRaw('SUM(COALESCE(coffee_area, total_area, 0)) as cultivated_area_ha')
            ->first();

        $availableCollectionStats = FarmCollection::query()
            ->whereIn('farm_id', $ownedFarmIds)
            ->where('status', 'pending')
            ->selectRaw('COUNT(*) as collection_count')
            ->selectRaw('COALESCE(SUM(quantity), 0) as quantity_kg')
            ->selectRaw('COALESCE(SUM(COALESCE(collection_price, 0) * quantity), 0) as portfolio_value')
            ->first();

        $farmCount = (int) ($farmStats->farm_count ?? 0);
        $pendingFarmCount = (int) ($farmStats->pending_farm_count ?? 0);
        $cultivatedAreaHa = (float) ($farmStats->cultivated_area_ha ?? 0);
        $availableCollectionCount = (int) ($availableCollectionStats->collection_count ?? 0);
        $availableQuantityKg = (float) ($availableCollectionStats->quantity_kg ?? 0);
        $portfolioValue = (float) ($availableCollectionStats->portfolio_value ?? 0);
        $avgPricePerKg = $availableQuantityKg > 0 ? $portfolioValue / $availableQuantityKg : null;

        $pipeline = $this->traceabilityPipeline($user->id);

        // Keep the directory response bounded as the registry grows.
        $farmersPerPage = (int) $request->query('farmers_per_page', 10);
        if (! in_array($farmersPerPage, [10, 25, 50], true)) {
            $farmersPerPage = 10;
        }

        $farmers = Farmer::query()
            ->with('cooperative')
            ->latest()
            ->paginate($farmersPerPage, ['*'], 'farmers_page')
            ->withQueryString();

        return Inertia::render('Farmer/FarmersPage', [
            'title' => 'Farmer Dashboard',
            'hasProfile' => $hasProfile,
            'currentRole' => $user->role,
            'roles' => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
            'myFarms' => [
                'data' => FarmResource::collection($farms->items())->resolve(),
                'meta' => [
                    'current_page' => $farms->currentPage(),
                    'last_page' => $farms->lastPage(),
                    'per_page' => $farms->perPage(),
                    'total' => $farms->total(),
                    'from' => $farms->firstItem(),
                    'to' => $farms->lastItem(),
                ],
            ],
            'farmers' => FarmerResource::collection($farmers->items())->resolve(),
            'farmerPagination' => [
                'current_page' => $farmers->currentPage(),
                'last_page' => $farmers->lastPage(),
                'per_page' => $farmers->perPage(),
                'total' => $farmers->total(),
            ],
            'importResult' => session('farmer_import_result'),
            'farmKpis' => [
                'farm_count' => $farmCount,
                'pending_farm_count' => $pendingFarmCount,
                'cultivated_area_ha' => round($cultivatedAreaHa, 2),
                'available_collection_count' => $availableCollectionCount,
                'available_quantity_kg' => round($availableQuantityKg, 2),
                'portfolio_value' => round($portfolioValue, 2),
                'avg_price_per_kg' => $avgPricePerKg !== null ? round($avgPricePerKg, 2) : null,
            ],
            'pipeline' => $pipeline,
            'cooperatives' => Cooperative::query()->orderBy('name')->get(['id', 'name']),
            'soilTypeOptions' => SoilMetadataResource::collection(SoilMetadata::query()->active()->get())->resolve(),
            'climaticZoneOptions' => ClimateZoneMetadataResource::collection(ClimateZoneMetadata::query()->active()->get())->resolve(),
        ]);
    }

    /**
     * Build the "Physical Coffee Traceability Flow" pipeline strip —
     * real counts/volumes traced through the same collection → batch →
     * lot → market → escrow chain FarmController::pipelineSummary()
     * follows for a single farm, aggregated here across every farm this
     * user owns. There is no Harvest step: the harvest tables were
     * permanently dropped (see 2026_08_27_100000_drop_harvest_tables.php)
     * and no replacement exists, so the chain goes straight from Farm to
     * Collection.
     *
     * @return array<int, array<string, mixed>>
     */
    private function traceabilityPipeline(int $userId): array
    {
        $ownedFarmIds = $this->farmsForUser($userId)->select('id');
        $ownedCollectionIds = FarmCollection::query()->whereIn('farm_id', $ownedFarmIds)->select('id');
        $farmStats = $this->farmsForUser($userId)
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_farm_count")
            ->selectRaw('SUM(CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL THEN 1 ELSE 0 END) as gps_mapped_farm_count')
            ->selectRaw('SUM(COALESCE(coffee_area, total_area, 0)) as cultivated_area_ha')
            ->first();

        $collectionStats = FarmCollection::query()
            ->whereIn('farm_id', $ownedFarmIds)
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity_kg')
            ->first();

        $batchLinks = BatchFarmCollection::query()->whereIn('farm_collection_id', $ownedCollectionIds);
        $batchedCollectionCount = (clone $batchLinks)->distinct()->count('farm_collection_id');
        $batchIds = (clone $batchLinks)->select('batch_id')->distinct();
        $batches = Batch::query()->whereIn('id', $batchIds);
        $latestBatch = (clone $batches)->latest()->first(['id', 'batch_number', 'weight', 'processing_method']);
        $totalBatchWeight = (clone $batches)->sum('weight');

        $lotIds = LotBatch::query()->whereIn('batch_id', $batchIds)->select('lot_id')->distinct();
        $lots = Lot::query()->whereIn('id', $lotIds);
        $totalLotWeight = (clone $lots)->sum('net_weight_kg');
        $firstLotProcess = (clone $lots)->orderBy('id')->value('process');
        $tokenisedLotCount = Lot::query()
            ->join('blockchains', 'blockchains.lot_id', '=', 'lots.id')
            ->whereIn('lots.id', $lotIds)
            ->count();

        $liveMarkets = Market::query()->whereIn('lot_id', $lotIds)->where('status', 'live');
        $liveMarketCount = (clone $liveMarkets)->count();
        $avgListedPrice = $liveMarketCount > 0 ? (clone $liveMarkets)->avg('price_per_unit') : null;

        $escrowHolds = EscrowAccount::query()->where('seller_id', $userId)->where('status', 'held');
        $escrowHoldCount = (clone $escrowHolds)->count();
        $escrowHoldValue = (clone $escrowHolds)->sum('amount');
        $gpsMappedFarmCount = (int) ($farmStats->gps_mapped_farm_count ?? 0);
        $activeFarmCount = (int) ($farmStats->active_farm_count ?? 0);
        $cultivatedAreaHa = round((float) ($farmStats->cultivated_area_ha ?? 0), 2);
        $totalCollectionKg = (float) ($collectionStats->total_quantity_kg ?? 0);

        return [
            'nodes' => [
                [
                    'step' => '1. Farm',
                    'value' => "{$activeFarmCount} Active",
                    'sub' => "{$cultivatedAreaHa} ha recorded",
                    'tag' => "GPS coordinates ({$gpsMappedFarmCount})",
                ],
                [
                    'step' => '2. Collection',
                    'value' => $totalCollectionKg,
                    'value_unit' => 'kg',
                    'sub' => 'Gate receipts',
                    'tag' => "{$batchedCollectionCount} Batched",
                    'tone' => 'secondary',
                ],
                [
                    'step' => '3. Batch Mill',
                    'value' => (float) $totalBatchWeight,
                    'value_unit' => 'kg',
                    'sub' => $latestBatch?->processing_method ?? 'Awaiting milling',
                    'tag' => $latestBatch?->batch_number ?? 'No Batches Yet',
                ],
                [
                    'step' => '4. Export Lot',
                    'value' => (float) $totalLotWeight,
                    'value_unit' => 'kg',
                    'sub' => $firstLotProcess ?? 'Not yet lotted',
                    'tag' => "{$tokenisedLotCount} Tokenised",
                    'tone' => 'tertiary',
                ],
                [
                    'step' => '5. Exchange',
                    'value' => $liveMarketCount > 0 ? 'Listed' : 'Not Listed',
                    'sub' => $avgListedPrice !== null ? '$' . number_format((float) $avgListedPrice, 2) . ' / kg' : 'No active listings',
                    'tag' => $liveMarketCount > 0 ? "{$liveMarketCount} Live in Marketplace" : 'No Listings',
                ],
            ],
            'escrow' => [
                'value' => (float) $escrowHoldValue,
                'sub' => 'Smart Escrow Hold',
                'tag' => $escrowHoldCount > 0 ? "{$escrowHoldCount} Active Holds" : 'No Active Holds',
            ],
        ];
    }

    /**
     * Scope farms to an administrator's explicit creator attribution while
     * retaining access to legacy farms linked through the ambiguous user_id.
     */
    private function farmsForUser(int $userId): Builder
    {
        return Farm::query()->where(function (Builder $query) use ($userId): void {
            $query->where('created_by_user_id', $userId)
                ->orWhere('user_id', $userId);
        });
    }

    /**
     * Show the farmer registration form.
     */
    public function create(): Response
    {
        Gate::authorize('create', Farmer::class);

        return Inertia::render('Farmer/Create', [
            'cooperatives' => Cooperative::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Handle a farmer registration submission.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Farmer::class);

        $validated = $this->validated($request);

        $farmer = $this->farmers->create($validated, $request->user()->id);

        return redirect()
            ->route('farmer.show', $farmer)
            ->with('success', 'Farmer registered successfully.');
    }

    /**
     * Bulk-import farmers from an uploaded Excel (.xlsx / .xls) file.
     * Parsing is delegated to ExcelImportHelper; row-to-record creation is
     * delegated to FarmerImportHelper.
     */
    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', Farmer::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $rows = ExcelImportHelper::readRows($request->file('file'));

        if ($rows === []) {
            return back()->with('error', 'The file has no data rows to import.');
        }

        $result = FarmerImportHelper::importRows($rows, $request->user()->id);

        session()->flash('farmer_import_result', $result);

        if ($result['imported'] === 0) {
            return back()->with('error', 'No farmers were imported — every row had errors.');
        }

        $message = $result['imported'].' farmer'.($result['imported'] === 1 ? '' : 's').' imported successfully.';
        if ($result['errors'] !== []) {
            $message .= ' '.count($result['errors']).' row(s) were skipped due to errors.';
        }

        return back()->with('success', $message);
    }

    /**
     * Return likely existing farmer records for the administrator to review
     * before completing registration.
     */
    public function duplicateCheck(Request $request): JsonResponse
    {
        Gate::authorize('create', Farmer::class);

        $criteria = $request->validate([
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'tel' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json([
            'duplicates' => $this->farmers->possibleDuplicates($criteria),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Farmer $farmer): Response
    {
        Gate::authorize('view', $farmer);

        $farmer->load(['cooperative', 'registration.adminUser']);

        // This relationship is the sole source of associated farms. Historical
        // rows with a null farmer_id remain unlinked and are intentionally
        // excluded, regardless of farms.user_id.
        $farms = $farmer->farms()
            ->with('cropVarieties:id,name,description')
            ->withCount('collections')
            ->withSum([
                'collections as collected_quantity_kg' => fn ($query) => $query->where('unit', 'kg'),
            ], 'quantity')
            ->orderBy('name')
            ->get();

        return Inertia::render('Farmer/FarmerProfile', [
            'farmer' => FarmerResource::make($farmer)->resolve(),
            'farms' => $farms->map(fn (Farm $farm): array => [
                ...FarmResource::make($farm)->resolve(),
                'can_edit' => Gate::allows('update', $farm),
            ])->values()->all(),
            'cooperatives' => Cooperative::query()->orderBy('name')->get(['id', 'name']),
            'canCreateFarm' => Gate::allows('create', Farm::class) && $farmer->status === 'active',
            'canEdit' => Gate::allows('update', $farmer),
            'canEditFarms' => $farms->contains(fn (Farm $farm): bool => Gate::allows('update', $farm)),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Farmer $farmer): RedirectResponse
    {
        Gate::authorize('update', $farmer);

        $validated = $this->validated($request, $farmer);

        $this->farmers->update($farmer, $validated, $request->user()->id);

        return redirect()
            ->route('farmer.show', $farmer)
            ->with('success', 'Farmer updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Farmer $farmer): RedirectResponse
    {
        Gate::authorize('delete', $farmer);

        $this->farmers->delete($farmer);

        return redirect()
            ->route('farmer.index')
            ->with('success', 'Farmer removed successfully.');
    }

    /**
     * Shared validation rules for store/update. `farmer_number` and
     * `national_id` must be unique, ignoring the current record on update.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Farmer $farmer = null): array
    {
        return $request->validate([
            'farmer_number' => ['nullable', 'string', 'max:50', 'unique:farmers,farmer_number,'.($farmer?->id ?? 'NULL')],
            'cooperative_id' => ['nullable', 'integer', 'exists:cooperatives,id'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'tel' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'county' => ['nullable', 'string', 'max:255'],
            'subcounty' => ['nullable', 'string', 'max:255'],
            'parish' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50', 'unique:farmers,national_id,'.($farmer?->id ?? 'NULL')],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'verification_status' => ['nullable', 'string', 'in:pending,verified,rejected'],
        ]);
    }
}
