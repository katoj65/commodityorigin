<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Resources\FarmCollectionResource;
use App\Http\Resources\BatchResource;
use App\Http\Resources\LotResource;
use App\Models\AcidityMetadata;
use App\Models\AftertasteMetadata;
use App\Models\AromaMetadata;
use App\Models\BodyMetadata;
use App\Models\Currency;
use App\Models\CropVarietyMetadata;
use App\Models\DryingMethodMetadata;
use App\Models\FlavorMetadata;
use App\Models\Inventory;
use App\Models\MillingMetadata;
use App\Models\Market;
use App\Models\Offer;
use App\Models\ProcessingMetadata;
use App\Models\SeasonMetadata;
use App\Services\CoffeeGradeService;
use App\Services\BatchService;
use App\Services\CountryService;
use App\Services\InventoryActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(
        private readonly CoffeeGradeService $coffeeGrades,
        private readonly CountryService $countries,
        private readonly InventoryActivationService $activation,
        private readonly BatchService $batches,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->canSellCoffee(), 403);

        $inventory = $user->inventory;
        $activationCode = null;

        if ($inventory?->isActive()) {
            $request->session()->forget($this->activationCodeSessionKey($inventory->id));
        } else {
            $result = $this->activation->ensurePendingActivation($user);
            $inventory = $result['inventory'];
            $sessionKey = $this->activationCodeSessionKey($inventory->id);

            if ($result['code'] !== null) {
                // The database stores only a hash. This encrypted, authenticated-session
                // value lets the local development screen redisplay the code on refresh.
                $request->session()->put($sessionKey, Crypt::encryptString($result['code']));
            }

            if (
                $inventory->status === Inventory::STATUS_PENDING_ACTIVATION
                && $inventory->activation_code_hash
                && $inventory->activation_code_expires_at?->isFuture()
            ) {
                $encryptedCode = $request->session()->get($sessionKey);
                if (is_string($encryptedCode)) {
                    try {
                        $activationCode = Crypt::decryptString($encryptedCode);
                    } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                        $request->session()->forget($sessionKey);
                    }
                }
            }
        }

        $isActive = $inventory?->isActive() ?? false;
        $expiresAt = $inventory?->activation_code_expires_at;
        $farmCollections = $isActive
            ? $inventory->farmCollections()->with('farm')->latest('collection_date')->get()
            : collect();
        $batches = $isActive
            ? $inventory->batches()->with(['lotBatches.lot', 'batchFarmCollections.farmCollection.farm'])->latest()->get()
            : collect();
        $lots = $isActive
            ? $inventory->lots()->with(['lotBatches.batch', 'market', 'blockchain'])->latest()->get()
            : collect();

        $collectionQuantitySummary = $farmCollections
            ->groupBy(fn ($collection): string => strtolower(trim((string) ($collection->unit ?: 'unit not recorded'))))
            ->map(fn ($rows, string $unit): string => number_format((float) $rows->sum('quantity'), 2).' '.$unit)
            ->values()
            ->join(' · ');

        $ownedLotIds = $lots->pluck('id');
        $ownedMarketListings = Market::query()
            ->where('user_id', $user->id)
            ->whereIn('lot_id', $ownedLotIds);
        $ownedMarketIds = (clone $ownedMarketListings)->select('id');
        $availableQuantitySql = 'COALESCE(markets.available_quantity, markets.quantity - COALESCE(markets.reserved_quantity, 0))';
        $publishedLotCount = (clone $ownedMarketListings)
            ->where('markets.status', 'live')
            ->where('markets.is_public', true)
            ->whereNotNull('markets.lot_id')
            ->whereHas('lot', fn ($query) => $query
                ->whereColumn('lots.user_id', 'markets.user_id')
                ->where('lots.status', 'listing_ready'))
            ->whereRaw($availableQuantitySql.' > 0')
            ->where(fn ($query) => $query
                ->whereNull('markets.metadata->offer_expires_at')
                ->orWhereDate('markets.metadata->offer_expires_at', '>=', now()->toDateString()))
            ->distinct('markets.lot_id')
            ->count('markets.lot_id');
        $buyerOfferCount = Offer::query()->whereIn('market_id', $ownedMarketIds)->count();
        $pendingBuyerOfferCount = Offer::query()
            ->whereIn('market_id', $ownedMarketIds)
            ->where('status', 'pending')
            ->count();

        $inventoryStats = [
            ['label' => 'Collections', 'value' => (string) $farmCollections->count(), 'unit' => 'records', 'detail' => $collectionQuantitySummary ?: 'No quantity recorded', 'note' => 'Farm-level intake', 'icon' => 'truck'],
            ['label' => 'Batches', 'value' => (string) $batches->count(), 'unit' => 'records', 'detail' => number_format((float) $batches->sum('weight'), 2).' kg net weight', 'note' => 'Processed coffee', 'icon' => 'layers'],
            ['label' => 'Lots', 'value' => (string) $lots->count(), 'unit' => 'records', 'detail' => number_format((float) $lots->sum('net_weight_kg'), 2).' kg net weight', 'note' => 'Commercial inventory', 'icon' => 'archive'],
            ['label' => 'Published lots', 'value' => (string) $publishedLotCount, 'unit' => 'lots', 'detail' => 'Live and available', 'note' => 'Public market listings', 'icon' => 'shop-window'],
            ['label' => 'Buyer offers', 'value' => (string) $buyerOfferCount, 'unit' => 'offers', 'detail' => 'Across your listings', 'note' => 'All linked buyer offers', 'icon' => 'chat-left-text'],
            ['label' => 'Awaiting review', 'value' => (string) $pendingBuyerOfferCount, 'unit' => 'offers', 'detail' => 'Pending response', 'note' => 'Buyer offers to review', 'icon' => 'hourglass-split'],
        ];

        return Inertia::render('Inventory/Inventory', [
            ...$this->modalOptions(),
            'initialTab' => in_array($request->query('tab'), ['collections', 'batches', 'lots'], true)
                ? $request->query('tab')
                : null,
            'inventoryState' => ! $inventory ? 'none' : ($isActive ? 'active' : 'pending_activation'),
            'activationCode' => $activationCode,
            'activationExpiresAt' => $expiresAt?->toIso8601String(),
            'activationRemainingSeconds' => $expiresAt?->isFuture() ? (int) now()->diffInSeconds($expiresAt) : 0,
            'canAddFarmCollections' => $isActive && ($user->isAdmin() || $user->canSellCoffee()),
            'inventoryStats' => $inventoryStats,
            'availableFarmCollections' => FarmCollectionResource::collection(
                $isActive
                    ? $this->batches->availableFarmCollections($user->id, $inventory->id)
                    : collect()
            )->resolve(),
            'availableBatches' => BatchResource::collection(
                $isActive
                    ? $this->batches->availableForLot($user->id, $inventory->id)
                    : collect()
            )->resolve(),
            'farmCollections' => FarmCollectionResource::collection($farmCollections)->resolve(),
            'batches' => BatchResource::collection($batches)->resolve(),
            'lots' => LotResource::collection($lots)->resolve(),
        ]);
    }

    public function verifyActivationCode(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->canSellCoffee(), 403);

        $validated = $request->validate(['code' => ['required', 'regex:/^\d{5}$/']]);
        $this->activation->verifyCode($request->user(), $validated['code']);
        $inventoryId = $request->user()->inventory?->id;
        if ($inventoryId) {
            $request->session()->forget($this->activationCodeSessionKey($inventoryId));
        }

        return redirect()->route('inventory.index')->with('success', 'Your inventory is now active.');
    }

    private function activationCodeSessionKey(int $inventoryId): string
    {
        return 'inventory.activation.display_code.'.$inventoryId;
    }

    /**
     * Every option list the "New Collection" / "New Batch" / "New Lot"
     * modals need — same source data as StoreController::inventoryContext(),
     * since these are the same modal components reused here rather than
     * rebuilt, just triggered from this page's own header buttons instead
     * of the store's "Register New ▾" dropdown.
     *
     * @return array<string, mixed>
     */
    private function modalOptions(): array
    {
        return [
            'processOptions' => ProcessingMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'dryingMethodOptions' => DryingMethodMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'millingOptions' => MillingMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'coffeeTypeOptions' => CropVarietyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'harvestSeasonOptions' => SeasonMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'coffeeGradeOptions' => $this->coffeeGrades->activeOptions()->pluck('name')->all(),
            'packagingTypeOptions' => ['GrainPro', 'Jute Only', 'Vacuum'],
            'originOptions' => $this->countries->coffeeProducers()->pluck('name')->all(),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'currencyCountries' => Currency::query()->pluck('country', 'code'),
            'flavorOptions' => FlavorMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (FlavorMetadata $flavor): array => [
                    'id' => $flavor->id,
                    'slug' => $flavor->slug,
                    'name' => $flavor->name,
                ]),
            'bodyOptions' => BodyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (BodyMetadata $body): array => [
                    'id' => $body->id,
                    'slug' => $body->slug,
                    'name' => $body->name,
                ]),
            'acidityOptions' => AcidityMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (AcidityMetadata $acidity): array => [
                    'id' => $acidity->id,
                    'slug' => $acidity->slug,
                    'name' => $acidity->name,
                ]),
            'aftertasteOptions' => AftertasteMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (AftertasteMetadata $aftertaste): array => [
                    'id' => $aftertaste->id,
                    'slug' => $aftertaste->slug,
                    'name' => $aftertaste->name,
                ]),
            'aromaOptions' => AromaMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (AromaMetadata $aroma): array => [
                    'id' => $aroma->id,
                    'slug' => $aroma->slug,
                    'name' => $aroma->name,
                ]),
        ];
    }
}
