<?php

namespace App\Http\Controllers\Lot;

use App\Helpers\ImageUploadHelper;
use App\Helpers\QrCodeHelper;
use App\Helpers\ExcelImportHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\LotActivityResource;
use App\Http\Resources\LotResource;
use App\Models\AcidityMetadata;
use App\Models\AftertasteMetadata;
use App\Models\AromaMetadata;
use App\Models\Batch;
use App\Models\BodyMetadata;
use App\Models\Currency;
use App\Models\DeliveryMethodMetadata;
use App\Models\DeliveryTermsMetadata;
use App\Models\FlavorMetadata;
use App\Models\IncotermMetadata;
use App\Models\Lot;
use App\Models\LotActivity;
use App\Models\LotActivityMetadata;
use App\Models\LotImage;
use App\Models\LotRequest;
use App\Models\LotSustainabilityVerification;
use App\Models\FarmCollection;
use App\Models\Market;
use App\Models\Offer;
use App\Models\PaymentMetadata;
use App\Models\SustainabilityVerificationMetadata;
use App\Services\CoffeeGradeService;
use App\Services\CountryService;
use App\Services\LotActivityService;
use App\Services\LotImageService;
use App\Services\LotService;
use App\Services\BuyerRequestWorkflowService;
use App\Services\LotSustainabilityVerificationService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LotController extends Controller
{
    public function __construct(
        private readonly LotService $lots,
        private readonly CoffeeGradeService $coffeeGrades,
        private readonly CountryService $countries,
        private readonly LotImageService $lotImages,
        private readonly LotActivityService $activities,
        private readonly LotSustainabilityVerificationService $sustainabilityVerifications,
        private readonly BuyerRequestWorkflowService $buyerRequests,
    ) {
    }

    /**
     * Show the legacy lot creation form.
     */
    public function create(): Response
    {
        Gate::authorize('create', Lot::class);

        return Inertia::render('Lot/Create', [
            'processOptions' => $this->lots->processingMethodOptions()->pluck('name')->all(),
            'coffeeGradeOptions' => $this->coffeeGrades->activeOptions()->pluck('name')->all(),
        ]);
    }

    /**
     * Store a newly created lot. The lot number is generated
     * automatically; linking a batch happens afterward from the lot
     * profile page.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Lot::class);

        $validated = $request->validate($this->lotCreationRules());

        $inventory = $request->user()->inventory;
        $isInventoryEntry = $request->routeIs('inventory.lots.store');

        abort_if($isInventoryEntry && ! $inventory?->isActive(), 403, 'Activate your inventory before adding a lot.');

        $lot = $this->lots->create($validated, $request->file('image'), $request->user()->id, $inventory?->isActive() ? $inventory->id : null);

        if ($isInventoryEntry) {
            return redirect()
                ->route('inventory.index', ['tab' => 'lots'])
                ->with('success', 'Lot added to your inventory.');
        }

        if ($request->boolean('return_to_index')) {
            return redirect()
                ->route('lot.index')
                ->with('success', 'Lot added successfully.');
        }

        return redirect()
            ->route('lot.show', $lot)
            ->with('success', 'Lot added successfully.');
    }

    /** Import validated lot rows from a CSV or Excel spreadsheet. */
    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', Lot::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        try {
            $rows = ExcelImportHelper::readRows($request->file('file'));
        } catch (\PhpOffice\PhpSpreadsheet\Exception) {
            throw ValidationException::withMessages(['file' => 'The spreadsheet could not be read. Save it as CSV, XLS, or XLSX and try again.']);
        }
        if (count($rows) > 200) {
            throw ValidationException::withMessages(['file' => 'Import up to 200 lot rows per file.']);
        }

        $user = $request->user();
        $inventory = $user->inventory;
        $importRules = $this->lotCreationRules();
        unset($importRules['image'], $importRules['flavor_ids'], $importRules['flavor_ids.*'], $importRules['batch_ids'], $importRules['batch_ids.*']);
        $allowedColumns = array_keys($importRules);
        $result = ['imported' => 0, 'errors' => []];

        DB::transaction(function () use ($rows, $allowedColumns, $importRules, $user, $inventory, &$result): void {
            foreach ($rows as $index => $row) {
                $row = array_intersect_key($row, array_flip($allowedColumns));
                $validator = Validator::make($row, $importRules);

                if ($validator->fails()) {
                    $result['errors'][] = [
                        'row' => $index + 2,
                        'errors' => $validator->errors()->all(),
                    ];

                    continue;
                }

                $data = $validator->validated();
                $this->lots->create(
                    $data,
                    null,
                    $user->id,
                    $inventory?->isActive() ? $inventory->id : null,
                );
                $result['imported']++;
            }
        }, 3);

        if ($rows === []) {
            $result['errors'][] = ['row' => 1, 'errors' => ['The file has no data rows.']];
        }

        $request->session()->flash('lot_import_result', $result);
        $message = $result['imported'] > 0
            ? $result['imported'].' lot'.($result['imported'] === 1 ? '' : 's').' imported'.($result['errors'] ? '; '.count($result['errors']).' row(s) skipped.' : '.')
            : 'No lots were imported. Check the row details and try again.';

        return redirect()->route('lot.index')
            ->with($result['imported'] > 0 ? 'success' : 'error', $message);
    }

    /** Validation shared by the create form and spreadsheet import. */
    private function lotCreationRules(): array
    {
        return [
            'lot_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'image' => ImageUploadHelper::rules(),
            'process' => [
                'required',
                'string',
                'max:100',
                Rule::exists('processing_metadata', 'name')->where('is_active', true),
            ],
            'grade' => [
                'required',
                'string',
                'max:100',
                Rule::exists('coffee_grades', 'name')->where('is_active', true),
            ],
            'variety' => [
                'required',
                'string',
                'max:100',
                Rule::exists('crop_variety_metadata', 'name')->where('is_active', true),
            ],
            'origin' => [
                'required',
                'string',
                'max:100',
                Rule::exists('countries', 'name')->where('is_coffee_producer', true),
            ],
            'region' => ['required', 'string', 'max:100'],
            'altitude' => ['nullable', 'numeric', 'between:0,5000'],
            'year_of_harvest' => ['required', 'integer', 'digits:4'],
            'moisture' => ['required', 'numeric', 'between:0,100'],
            'defects_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'screen' => ['required', 'string', 'max:50'],
            'packaging_type' => ['nullable', 'string', Rule::in(['GrainPro', 'Jute Only', 'Vacuum'])],
            'quantity_bags' => ['required', 'integer', 'min:1'],
            'bag_weight_kg' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'quality_score' => ['nullable', 'numeric', 'between:0,100'],
            'acidity' => ['nullable', 'string', Rule::exists('acidity_metadata', 'slug')->where('is_active', true)],
            'body' => ['nullable', 'string', Rule::exists('body_metadata', 'slug')->where('is_active', true)],
            'flavor' => ['nullable', 'string', Rule::exists('flavor_metadata', 'slug')->where('is_active', true)],
            'aroma' => ['nullable', 'string', Rule::exists('aroma_metadata', 'slug')->where('is_active', true)],
            'balance' => ['nullable', 'numeric', 'between:0,10'],
            'aftertaste' => ['nullable', 'string', Rule::exists('aftertaste_metadata', 'slug')->where('is_active', true)],
            'flavor_ids' => ['nullable', 'array'],
            'flavor_ids.*' => ['integer', 'exists:flavor_metadata,id'],
            'batch_ids' => ['nullable', 'array', 'max:100'],
            'batch_ids.*' => ['integer', 'distinct', 'exists:batches,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Store a newly created lot against a batch.
     */
    public function storeFromBatch(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('create', [Lot::class, $batch]);

        $validated = $request->validate([
            'lot_number' => ['required', 'string', 'max:100', 'unique:lots,lot_number'],
            'lot_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'image' => ImageUploadHelper::rules(),
            'allocation_kg' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'quantity_bags' => ['required', 'integer', 'min:1'],
            'bag_weight_kg' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'grade' => ['required', 'string', 'max:100'],
            'process' => [
                'required',
                'string',
                'max:100',
                Rule::exists('processing_metadata', 'name')->where('is_active', true),
            ],
            'packaging_type' => ['required', 'string', Rule::in(['GrainPro', 'Jute Only', 'Vacuum'])],
            'quality_score' => ['nullable', 'numeric', 'between:0,100'],
            'acidity' => ['nullable', 'string', Rule::exists('acidity_metadata', 'slug')->where('is_active', true)],
            'body' => ['nullable', 'string', Rule::exists('body_metadata', 'slug')->where('is_active', true)],
            'flavor' => ['nullable', 'string', Rule::exists('flavor_metadata', 'slug')->where('is_active', true)],
            'aroma' => ['nullable', 'string', Rule::exists('aroma_metadata', 'slug')->where('is_active', true)],
            'balance' => ['nullable', 'numeric', 'between:0,10'],
            'aftertaste' => ['nullable', 'string', Rule::exists('aftertaste_metadata', 'slug')->where('is_active', true)],
            'flavor_ids' => ['nullable', 'array'],
            'flavor_ids.*' => ['integer', 'exists:flavor_metadata,id'],
            'price' => ['required', 'numeric', 'min:'.($request->boolean('publish_as_offer') ? '0.01' : '0')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'publish_as_offer' => ['nullable', 'boolean'],
            'offer_currency' => [Rule::requiredIf(fn (): bool => $request->boolean('publish_as_offer')), 'nullable', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'pricing_type' => [Rule::requiredIf(fn (): bool => $request->boolean('publish_as_offer')), 'nullable', 'string', Rule::in(['fixed', 'negotiable'])],
            'offered_quantity' => [Rule::requiredIf(fn (): bool => $request->boolean('publish_as_offer')), 'nullable', 'numeric', 'gt:0', 'lte:allocation_kg', 'decimal:0,2'],
            'minimum_order_quantity' => ['nullable', 'numeric', 'gt:0', 'lte:offered_quantity', 'decimal:0,2'],
            'delivery_location' => ['nullable', 'string', 'max:255'],
            'offer_incoterm' => ['nullable', 'string', Rule::exists('incoterm_metadata', 'slug')->where('is_active', true)],
            'offer_payment_terms' => ['nullable', 'string', Rule::exists('payment_metadata', 'slug')->where('is_active', true)],
            'expected_availability_date' => ['nullable', 'date', 'after_or_equal:today'],
            'offer_expires_at' => ['nullable', 'date', 'after_or_equal:today'],
            'commercial_notes' => ['nullable', 'string', 'max:2000'],
            'submission_intent' => ['nullable', 'string', Rule::in(['draft', 'create', 'create_and_tokenise', 'create_and_list'])],
        ]);

        $inventory = $request->user()->inventory;
        abort_if($request->routeIs('inventory.lots.store') && ! $inventory?->isActive(), 403, 'Activate your inventory before adding a lot.');

        $result = $this->lots->createFromBatch($validated, $request->file('image'), $batch, $request->user()->id, $inventory?->isActive() ? $inventory->id : null);

        $message = $result['market']
            ? 'Lot created and published as an offer.'
            : ($result['fully_allocated']
                ? 'Lot created and the batch is now fully allocated.'
                : 'Lot created successfully from the selected batch.');

        return back()->with('success', $message);
    }

    /**
     * Show the lot profile page.
     */
    public function show(Lot $lot): Response
    {
        Gate::authorize('view', $lot);
        $this->lots->ensureQrCode($lot);

        $lot->load([
            'lotBatches.batch.user',
            'lotBatches.batch.batchFarmCollections.farmCollection.farm.certifications',
            'lotBatchFarmCollections.farmCollection.farm',
            'user',
            'market',
            'images',
            'flavors',
            'blockchain.user',
            'activities.user',
            'storageProfile',
            'sustainabilityVerifications',
        ]);

        return Inertia::render('Lot/LotProfile', [
            'lot' => LotResource::make($lot)->resolve(),
            'processOptions' => $this->lots->processingMethodOptions()->pluck('name')->all(),
            'coffeeGradeOptions' => $this->coffeeGrades->activeOptions()->pluck('name')->all(),
            'varietyOptions' => $this->lots->varietyOptions()->pluck('name')->all(),
            'originOptions' => $this->countries->coffeeProducers()->pluck('name')->all(),
            'packagingTypeOptions' => ['GrainPro', 'Jute Only', 'Vacuum'],
            'flavorOptions' => $this->lots->activeFlavorOptions()->map(fn (FlavorMetadata $flavor): array => [
                'id' => $flavor->id,
                'slug' => $flavor->slug,
                'name' => $flavor->name,
            ]),
            'bodyOptions' => $this->lots->activeBodyOptions()->map(fn (BodyMetadata $body): array => [
                'id' => $body->id,
                'slug' => $body->slug,
                'name' => $body->name,
            ]),
            'acidityOptions' => $this->lots->activeAcidityOptions()->map(fn (AcidityMetadata $acidity): array => [
                'id' => $acidity->id,
                'slug' => $acidity->slug,
                'name' => $acidity->name,
            ]),
            'aftertasteOptions' => $this->lots->activeAftertasteOptions()->map(fn (AftertasteMetadata $aftertaste): array => [
                'id' => $aftertaste->id,
                'slug' => $aftertaste->slug,
                'name' => $aftertaste->name,
            ]),
            'aromaOptions' => $this->lots->activeAromaOptions()->map(fn (AromaMetadata $aroma): array => [
                'id' => $aroma->id,
                'slug' => $aroma->slug,
                'name' => $aroma->name,
            ]),
            'deliveryMethodOptions' => DeliveryMethodMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (DeliveryMethodMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'incotermOptions' => IncotermMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (IncotermMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'paymentOptions' => PaymentMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (PaymentMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'deliveryTermsOptions' => DeliveryTermsMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (DeliveryTermsMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'sustainabilityVerificationOptions' => SustainabilityVerificationMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name', 'description'])
                ->map(fn (SustainabilityVerificationMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                    'description' => $option->description,
                ]),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'currencyCountries' => Currency::query()->pluck('country', 'code'),
            'activities' => LotActivityResource::collection($this->activities->forLot($lot))->resolve(),
            'activityOptions' => LotActivityMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (LotActivityMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
        ]);
    }

    /**
     * Update the specified lot.
     */
    public function update(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $validated = $request->validate([
            'lot_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'image' => ImageUploadHelper::rules(),
            'process' => [
                'required',
                'string',
                'max:100',
                Rule::exists('processing_metadata', 'name')->where('is_active', true),
            ],
            'grade' => [
                'required',
                'string',
                'max:100',
                Rule::exists('coffee_grades', 'name')->where('is_active', true),
            ],
            'variety' => [
                'required',
                'string',
                'max:100',
                Rule::exists('crop_variety_metadata', 'name')->where('is_active', true),
            ],
            'origin' => [
                'required',
                'string',
                'max:100',
                Rule::exists('countries', 'name')->where('is_coffee_producer', true),
            ],
            'region' => ['required', 'string', 'max:100'],
            'altitude' => ['nullable', 'numeric', 'between:0,5000'],
            'year_of_harvest' => ['required', 'integer', 'digits:4'],
            'moisture' => ['required', 'numeric', 'between:0,100'],
            'defects_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'screen' => ['required', 'string', 'max:50'],
            'packaging_type' => ['nullable', 'string', Rule::in(['GrainPro', 'Jute Only', 'Vacuum'])],
            'quantity_bags' => ['required', 'integer', 'min:1'],
            'bag_weight_kg' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'quality_score' => ['nullable', 'numeric', 'between:0,100'],
            'acidity' => ['nullable', 'string', Rule::exists('acidity_metadata', 'slug')->where('is_active', true)],
            'body' => ['nullable', 'string', Rule::exists('body_metadata', 'slug')->where('is_active', true)],
            'flavor' => ['nullable', 'string', Rule::exists('flavor_metadata', 'slug')->where('is_active', true)],
            'aroma' => ['nullable', 'string', Rule::exists('aroma_metadata', 'slug')->where('is_active', true)],
            'balance' => ['nullable', 'numeric', 'between:0,10'],
            'aftertaste' => ['nullable', 'string', Rule::exists('aftertaste_metadata', 'slug')->where('is_active', true)],
            'flavor_ids' => ['nullable', 'array'],
            'flavor_ids.*' => ['integer', 'exists:flavor_metadata,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->lots->update($lot, $validated, $request->file('image'));

        return back()->with('success', 'Lot updated successfully.');
    }

    /**
     * Delete the specified lot.
     */
    public function destroy(Lot $lot): RedirectResponse
    {
        Gate::authorize('delete', $lot);

        $this->lots->destroy($lot);

        return redirect()->route('store.show')->with('success', 'Lot deleted successfully.');
    }

    /**
     * Link a batch to this lot, found by its batch_number, via the
     * lot_batch pivot table.
     */
    public function attachBatch(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $validated = $request->validate([
            'batch_number' => ['required', 'string', 'max:255'],
            'allocation_kg' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        $this->lots->attachBatchByNumber($lot, $validated['batch_number'], $request->user()->id, (float) $validated['allocation_kg']);

        return back()->with('success', 'Batch linked to this lot.');
    }

    /**
     * Legacy endpoint retained for compatibility. Lot-to-batch links are
     * traceability records and the service rejects ordinary deletion.
     */
    public function detachBatch(Lot $lot, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $this->lots->detachBatch($lot, $batch);

        return back()->with('success', 'Batch removed from this lot.');
    }

    /**
     * Record a manual activity-log entry for this lot — `event` must be
     * an active slug in lot_activity_metadata.
     */
    public function storeActivity(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $validated = $request->validate([
            'event' => [
                'required',
                'string',
                Rule::exists('lot_activity_metadata', 'slug')->where('is_active', true),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $this->activities->record($lot, $validated['event'], $validated['description'] ?? null, $request->user()->id);

        return back()->with('success', 'Activity recorded.');
    }

    /**
     * Remove one activity-log entry from this lot.
     */
    public function destroyActivity(Lot $lot, LotActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $lot);
        abort_unless((int) $activity->lot_id === (int) $lot->id, 404);

        $this->activities->delete($activity);

        return back()->with('success', 'Activity removed.');
    }

    /**
     * Add a sustainability/compliance checklist item to this lot — `item`
     * is typically sourced from an active sustainability_verification_metadata
     * option on the frontend, but is stored as free text here.
     */
    public function storeSustainabilityVerification(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $validated = $request->validate([
            'item' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['order'] = $lot->sustainabilityVerifications()->count();

        $this->sustainabilityVerifications->store($lot, $validated);

        return back()->with('success', 'Sustainability verification added.');
    }

    /**
     * Remove a sustainability/compliance checklist item from this lot.
     */
    public function destroySustainabilityVerification(Lot $lot, LotSustainabilityVerification $sustainabilityVerification): RedirectResponse
    {
        Gate::authorize('update', $lot);
        abort_unless((int) $sustainabilityVerification->lot_id === (int) $lot->id, 404);

        $this->sustainabilityVerifications->delete($sustainabilityVerification);

        return back()->with('success', 'Sustainability verification removed.');
    }

    /**
     * Publish a lot to the live market.
     */
    public function publish(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('publish', $lot);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'available_quantity' => ['nullable', 'numeric', 'gt:0', 'lte:quantity'],
            'reserved_quantity' => [
                'nullable',
                'numeric',
                'min:0',
                'lte:quantity',
                function (string $attribute, mixed $value, Closure $fail) use ($lot, $request): void {
                    if ($lot->net_weight_kg !== null && (float) $value > (float) $lot->net_weight_kg) {
                        $fail("The reserved quantity cannot exceed the lot's recorded weight ({$lot->net_weight_kg} kg).");
                    }
                    $available = $request->input('available_quantity', $request->input('quantity'));
                    $quantity = $request->input('quantity');
                    if (is_numeric($available) && is_numeric($value) && is_numeric($quantity)
                        && (float) $available + (float) $value > (float) $quantity) {
                        $fail('Available and reserved quantity cannot exceed the listed quantity.');
                    }
                },
            ],
            'unit' => ['nullable', 'string', 'max:20'],
            'currency' => ['nullable', 'string', 'size:3'],
            'price_per_unit' => ['required', 'numeric', 'min:0'],
            'pricing_type' => ['nullable', 'string', Rule::in(['fixed', 'negotiable', 'auction'])],
            'minimum_order_quantity' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', Rule::exists('payment_metadata', 'slug')->where('is_active', true)],
            'delivery_terms' => ['nullable', 'string', Rule::exists('delivery_terms_metadata', 'slug')->where('is_active', true)],
            'delivery_location' => ['nullable', 'string', 'max:255'],
            'available_from' => ['nullable', 'string', 'max:255'],
            'delivery_method' => ['nullable', 'string', Rule::exists('delivery_method_metadata', 'slug')->where('is_active', true)],
            'incoterm' => ['required', 'string', Rule::exists('incoterm_metadata', 'slug')->where('is_active', true)],
            'dispatch' => ['nullable', 'string', 'max:255'],
            'transport_arrangement' => ['nullable', 'string', 'max:255'],
            'insurance_arrangement' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        if (! $this->lots->publish($lot, $request->user(), $validated)) {
            return back()->with('error', 'This lot is already published to the market.');
        }

        return back()->with('success', 'Lot published to market successfully.');
    }

    /**
     * Add up to LotImageService::MAX_IMAGES gallery photos to a lot —
     * owner only. Extra files beyond the remaining slots are silently
     * dropped rather than erroring.
     */
    public function storeImages(Request $request, Lot $lot): RedirectResponse
    {
        Gate::authorize('update', $lot);

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ImageUploadHelper::itemRules(),
        ]);

        $this->lotImages->store($lot, $validated['images']);

        return back();
    }

    /**
     * Remove one gallery photo from a lot — owner only.
     */
    public function destroyImage(Lot $lot, LotImage $image): RedirectResponse
    {
        Gate::authorize('update', $lot);
        abort_unless($image->lot_id === $lot->id, 404);

        $this->lotImages->delete($image);

        return back();
    }

    /**
     * Remove a lot's live market listing.
     */
    public function unpublish(Lot $lot): RedirectResponse
    {
        Gate::authorize('publish', $lot);

        $this->lots->unpublish($lot);

        return back()->with('success', 'Lot removed from the market.');
    }

    /**
     * Placeholder for tokenized lot publishing — not yet implemented.
     */
    public function publishLot(): void {}

    /**
     * Show the lot traceability page. Eager-loads the full origin chain —
     * batches, their farm collections, each collection's farm, and that
     * farm's owner(s) — plus the users who recorded each step.
     */
    public function lotTraceability(Lot $lot): Response
    {
        Gate::authorize('view', $lot);
        $lot->load([
            'lotBatches.batch.batchFarmCollections.farmCollection.farm.owners.user',
            'lotBatches.batch.batchFarmCollections.farmCollection.user',
            'lotBatches.batch.user',
            'user',
            'blockchain',
            'flavors',
        ]);

        return Inertia::render('Lot/LotTraceability', $this->lots->traceabilityData($lot));
    }

    /**
     * Public, privacy-scoped lot traceability page for the permanent QR URL.
     * The opaque token is the only identifier accepted by this endpoint.
     */
    public function publicTraceability(string $token): Response
    {
        $lot = Lot::query()
            ->where('public_traceability_token', $token)
            ->with('flavors')
            ->firstOrFail();

        // A QR identity can outlive a withdrawn or expired listing, but it is
        // only made public once this lot has been represented in the market.
        abort_unless($lot->markets()->where('is_public', true)->exists(), 404);

        $coffeeType = in_array(strtolower((string) $lot->variety), ['arabica', 'robusta'], true)
            ? ucfirst(strtolower((string) $lot->variety))
            : null;

        return Inertia::render('Lot/PublicTraceability', [
            'lot' => [
                'reference' => $lot->lot_number,
                'name' => $lot->lot_name,
                'coffee_type' => $coffeeType,
                'variety' => $coffeeType ? null : $lot->variety,
                'origin' => $lot->origin,
                'region' => $lot->region,
                'altitude' => $lot->altitude,
                'harvest_year' => $lot->year_of_harvest,
                'processing_method' => $lot->process,
                'grade' => $lot->grade,
                'screen_size' => $lot->screen,
                'moisture' => $lot->moisture,
                'defects_percentage' => $lot->defects_percentage,
                'cup_score' => $lot->quality_score,
                'sensory_notes' => $lot->flavors->pluck('name')->filter()->values()->all(),
            ],
        ]);
    }

    /**
     * Download the lot's traceability QR code as a standalone SVG file.
     */
    public function downloadQr(Lot $lot): StreamedResponse
    {
        Gate::authorize('view', $lot);
        $this->lots->ensureQrCode($lot);

        return response()->streamDownload(
            function () use ($lot): void {
                echo QrCodeHelper::forLotFile($lot);
            },
            ($lot->lot_number ?: 'lot').'-qr.svg',
            ['Content-Type' => 'image/svg+xml']
        );
    }

    /**
     * Show the lot index page.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Lot::class);

        $user = $request->user();
        $lots = Lot::query()
            ->with(['market', 'user'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->get();
        $ownedLotIds = $lots->modelKeys();
        $discoverableMarkets = Market::query()
            ->whereIn('lot_id', $ownedLotIds)
            ->publiclyDiscoverable();
        $discoverableMarketIds = (clone $discoverableMarkets)->select('markets.id');
        $farmCollectionsCount = FarmCollection::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->count();
        $batchesCount = Batch::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->count();
        $workspaceLinks = [
            ['label' => 'Farm collections', 'count' => $farmCollectionsCount, 'detail' => 'records', 'icon' => 'bi-basket2', 'href' => route('farm-collection.index')],
            ['label' => 'Batches', 'count' => $batchesCount, 'detail' => 'batches', 'icon' => 'bi-boxes', 'href' => route('batch.index')],
            ['label' => 'Lots', 'count' => $lots->count(), 'detail' => 'lots', 'icon' => 'bi-archive', 'href' => route('lot.index')],
            ['label' => 'Market listings', 'count' => (clone $discoverableMarkets)->count(), 'detail' => 'public & available', 'icon' => 'bi-shop', 'href' => route('market.index')],
            ['label' => 'Offers', 'count' => Offer::query()->whereIn('market_id', $discoverableMarketIds)->count(), 'detail' => 'linked offers', 'icon' => 'bi-tag', 'href' => route('offers.mine')],
        ];
        $myListings = Market::query()
            ->where('user_id', $user->id)
            ->with('lot')
            ->withCount('offers')
            ->latest('markets.created_at')
            ->get()
            ->map(function (Market $market) use ($user): array {
                $lot = $market->lot?->user_id === $user->id ? $market->lot : null;
                $expiry = data_get($market->metadata, 'offer_expires_at');
                $available = $market->available_quantity !== null
                    ? (float) $market->available_quantity
                    : max((float) $market->quantity - (float) ($market->reserved_quantity ?? 0), 0);
                $isPublished = $market->status === 'live'
                    && $market->is_public
                    && $available > 0
                    && (! $expiry || $expiry >= now()->toDateString());
                $status = $expiry && $expiry < now()->toDateString()
                    ? 'Expired'
                    : ($market->status === 'live'
                        ? ($isPublished ? 'Published' : 'Unavailable')
                        : ucfirst(str_replace('_', ' ', (string) $market->status)));

                return [
                    'id' => $market->id,
                    'lot_id' => $lot?->id,
                    'reference' => $lot?->lot_number ?: 'Offer #'.$market->id,
                    'title' => $market->title ?: $lot?->lot_name ?: $lot?->variety ?: 'Coffee lot',
                    'coffee' => trim(implode(' · ', array_filter([$lot?->variety, $lot?->grade, $lot?->process]))) ?: 'Coffee details not recorded',
                    'quantity' => (float) $market->quantity,
                    'available_quantity' => $available,
                    'unit' => $market->unit ?: 'kg',
                    'price' => $market->price_per_unit !== null ? (float) $market->price_per_unit : null,
                    'currency' => $market->currency ?: 'USD',
                    'status' => $status,
                    'offers_count' => (int) $market->offers_count,
                ];
            })
            ->values();
        $receivedOffers = Offer::query()
            ->with(['user', 'market'])
            ->whereHas('market', fn ($market) => $market->where('user_id', $user->id))
            ->latest('offers.created_at')
            ->limit(20)
            ->get()
            ->map(fn (Offer $offer): array => [
                'id' => $offer->id,
                'reference' => $offer->offer_number,
                'listing' => $offer->market?->title ?: ($offer->market_id ? 'Listing #'.$offer->market_id : 'Listing not linked'),
                'buyer' => $offer->user?->name ?: 'Buyer not recorded',
                'quantity' => (float) $offer->quantity,
                'unit_price' => (float) $offer->unit_price,
                'total_amount' => (float) $offer->total_amount,
                'currency' => $offer->currency ?: 'USD',
                'status' => ucfirst((string) $offer->status),
                'created_at' => $offer->created_at?->toDateString(),
            ])
            ->values();

        return Inertia::render('Lot/LotPage', [
            'processOptions' => $this->lots->processingMethodOptions()->pluck('name')->all(),
            'coffeeGradeOptions' => $this->coffeeGrades->activeOptions()->pluck('name')->all(),
            'packagingTypeOptions' => ['GrainPro', 'Jute Only', 'Vacuum'],
            'varietyOptions' => $this->lots->varietyOptions()->pluck('name')->all(),
            'originOptions' => $this->countries->coffeeProducers()->pluck('name')->all(),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code')
                ->all(),
            'currencyCountries' => Currency::query()->pluck('country', 'code'),
            'flavorOptions' => $this->lots->activeFlavorOptions()->map(fn ($item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
            ])->all(),
            'bodyOptions' => $this->lots->activeBodyOptions()->map(fn ($item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
            ])->all(),
            'acidityOptions' => $this->lots->activeAcidityOptions()->map(fn ($item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
            ])->all(),
            'aftertasteOptions' => $this->lots->activeAftertasteOptions()->map(fn ($item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
            ])->all(),
            'aromaOptions' => $this->lots->activeAromaOptions()->map(fn ($item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
            ])->all(),
            'lots' => [
                'data' => LotResource::collection($lots)->resolve(),
                'meta' => [
                    'total' => $lots->count(),
                    'current_page' => 1,
                    'last_page' => 1,
                    'from' => $lots->isEmpty() ? 0 : 1,
                    'to' => $lots->count(),
                ],
            ],
            'workspaceLinks' => $workspaceLinks,
            'myListings' => $myListings,
            'receivedOffers' => $receivedOffers,
            'lotImportResult' => $request->session()->get('lot_import_result'),
            'filters' => [],
        ]);
    }

    /**
     * Store a new buyer lot request.
     */
    public function storeLotRequest(Request $request): RedirectResponse
    {
        Gate::authorize('create', LotRequest::class);
        $validated = $request->validate([
            'crop_type' => ['required', 'string', 'max:255'],
            'variety' => ['nullable', 'string', 'max:255'],
            'grade' => ['required', 'string', 'max:255'],
            'amount' => ['nullable'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $lotRequest = $this->buyerRequests->publish([
            ...$validated,
            'submission_token' => (string) \Illuminate\Support\Str::uuid(),
            'unit' => 'kg',
        ], $request->user());

        return redirect()->route('buyer-requests.show', $lotRequest)
            ->with('success', 'Buyer request published. Matching seller businesses will be notified when eligible inventory is found.');
    }

    /**
     * Show the detail page for a single lot request.
     */
    public function showLotRequest(Request $request, LotRequest $lotRequest): Response
    {
        $lotRequest->load('user');

        return Inertia::render('Lot/LotRequestDetails', [
            'lotRequest' => $lotRequest,
            'canEdit' => $request->user()->can('update', $lotRequest),
            'canDelete' => $request->user()->can('delete', $lotRequest),
        ]);
    }

    /**
     * Update an existing lot request (owner or admin only).
     */
    public function updateLotRequest(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('update', $lotRequest);

        $data = $request->validate([
            'crop_type' => ['required', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->lots->updateRequest($lotRequest, $data);

        return redirect()->route('lot.request.show', $lotRequest)
            ->with('success', 'Lot request updated.');
    }

    /**
     * Delete a lot request (owner or admin only).
     */
    public function destroyLotRequest(LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('delete', $lotRequest);

        if ($lotRequest->quotes()->exists() || $lotRequest->notificationDeliveries()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'request' => 'This request has offer or notification history and cannot be deleted. Close or cancel it to preserve its history.',
            ]);
        }

        $this->lots->destroyRequest($lotRequest);

        return redirect()->route('dashboard')
            ->with('success', 'Lot request deleted.');
    }

    /**
     * Show the paginated lot requests index with search and filter support.
     */
    public function lotRequestIndex(Request $request): Response
    {
        return Inertia::render('Lot/LotRequests', [
            'requests' => $this->lots->paginatedRequests($request->only(['search', 'status', 'crop_type'])),
            'filters' => $request->only(['search', 'status', 'crop_type']),
        ]);
    }
}
