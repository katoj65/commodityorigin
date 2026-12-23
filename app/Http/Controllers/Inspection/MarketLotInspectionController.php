<?php

namespace App\Http\Controllers\Inspection;

use App\Http\Controllers\Controller;
use App\Models\CropVarietyMetadata;
use App\Models\Market;
use App\Services\MarketService;
use App\Models\Currency;
use App\Models\OrderInspection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MarketLotInspectionController extends Controller
{
    public function __construct(private readonly MarketService $markets)
    {
    }

    public function show(Request $request, int $id): Response
    {
        $market = $this->markets->inspectionListing($id);
        abort_unless($market, 404);

        $lot = $market->lot;
        $farmCollections = collect();
        if ($lot) {
            $farmCollections = $lot->lotBatchFarmCollections
                ->map(fn ($link) => $link->farmCollection)
                ->merge($lot->lotBatches->flatMap(fn ($lotBatch) => $lotBatch->batch?->batchFarmCollections->map(fn ($link) => $link->farmCollection) ?? collect()))
                ->filter()
                ->unique('id')
                ->values();
        }

        $farmDetails = [];
        $farmDetailsRestricted = false;
        if ($request->user()->isAdmin() && $farmCollections->isNotEmpty()) {
            $farms = $farmCollections->load('farm.farmer.cooperative')->pluck('farm')->filter()->unique('id');
            $farmDetails = $farms->map(fn ($farm): array => [
                'name' => $farm->name,
                'reference' => $farm->farm_code,
                'district' => $farm->district,
                'region' => $farm->region,
                'country' => $farm->country,
                'area' => $farm->coffee_area ?: $farm->total_area,
                'area_unit' => 'ha',
                'coffee_type' => $farm->coffee_type,
                'latitude' => $farm->latitude,
                'longitude' => $farm->longitude,
                'producer' => trim(implode(' ', array_filter([
                    $farm->farmer?->first_name,
                    $farm->farmer?->middle_name,
                    $farm->farmer?->last_name,
                ]))) ?: null,
                'producer_reference' => $farm->farmer?->farmer_number,
                'cooperative' => $farm->farmer?->cooperative?->name,
                'membership_status' => $farm->farmer?->membership_status,
            ])->values()->all();
        } elseif ($farmCollections->isNotEmpty()) {
            $farmDetailsRestricted = true;
        }

        $batches = $lot?->lotBatches->map(fn ($link) => $link->batch)->filter()->values() ?? collect();
        $timeline = collect();
        foreach ($farmCollections as $collection) {
            $timeline->push([
                'date' => $collection->collection_date?->toDateString(),
                'title' => 'Farm collection recorded',
                'reference' => $collection->collection_code ?: $collection->reference,
                'detail' => collect([$collection->coffee_type, $collection->variety, $collection->harvest_season])->filter()->implode(' · '),
                'source' => 'Farm collection',
            ]);
        }
        foreach ($batches as $batch) {
            $timeline->push([
                'date' => $batch->processing_date?->toDateString(),
                'title' => 'Processing batch recorded',
                'reference' => $batch->batch_number,
                'detail' => collect([$batch->processing_method, $batch->screen_size ? 'Screen '.$batch->screen_size : null])->filter()->implode(' · '),
                'source' => 'Batch',
            ]);
            if ($batch->batchStorage) {
                $timeline->push([
                    'date' => $batch->batchStorage->date_stored?->toDateString(),
                    'title' => 'Batch storage recorded',
                    'reference' => $batch->batch_number,
                    'detail' => collect([$batch->batchStorage->location, $batch->batchStorage->packaging_spec])->filter()->implode(' · '),
                    'source' => 'Batch storage',
                ]);
            }
        }
        if ($lot) {
            $timeline->push([
                'date' => $lot->created_at?->toDateString(),
                'title' => 'Physical lot created',
                'reference' => $lot->lot_number,
                'detail' => collect([$lot->grade, $lot->process])->filter()->implode(' · '),
                'source' => 'Lot',
            ]);
            if ($lot->storageProfile) {
                $timeline->push([
                    'date' => $lot->storageProfile->created_at?->toDateString(),
                    'title' => 'Lot storage details recorded',
                    'reference' => null,
                    'detail' => collect([$lot->storageProfile->warehouse, $lot->storageProfile->storage_location, $lot->storageProfile->storage_condition])->filter()->implode(' · '),
                    'source' => 'Lot storage profile',
                ]);
            }
            if ($lot->warehouse) {
                $timeline->push([
                    'date' => $lot->warehouse->date_stored?->toDateString(),
                    'title' => 'Warehouse storage recorded',
                    'reference' => $lot->lot_number,
                    'detail' => collect([$lot->warehouse->packaging_spec, $lot->warehouse->quantity_stored_kg ? $lot->warehouse->quantity_stored_kg.' kg recorded' : null])->filter()->implode(' · '),
                    'source' => 'Warehouse record',
                ]);
            }
            foreach ($lot->activities as $activity) {
                $timeline->push([
                    'date' => $activity->created_at?->toDateString(),
                    'title' => $activity->event ?: 'Lot activity',
                    'reference' => null,
                    'detail' => $activity->description,
                    'source' => 'Lot activity',
                ]);
            }
        }
        $timeline->push([
            'date' => $market->created_at?->toDateString(),
            'title' => 'Market listing published',
            'reference' => 'Listing #'.$market->id,
            'detail' => $market->title,
            'source' => 'Market listing',
        ]);
        $timeline = $timeline->sortBy(fn (array $entry) => $entry['date'] ?? '9999-12-31')->values();

        $inspectionSummary = $this->markets->exchangeInspectionSummary($market);
        $available = $this->markets->availableListingQuantity($market);
        // An enquiry is a non-binding request against the live public market
        // record. The seller confirms physical quantity and terms later.
        $isAvailableToBuyer = $market->status === 'live'
            && (bool) $market->is_public
            && $market->user_id !== null
            && (int) $market->user_id !== (int) $request->user()->id;
        $canRequestSample = $market->status === 'live'
            && (bool) $market->is_public
            && $market->user_id !== null
            && $lot !== null
            && (int) $lot->user_id === (int) $market->user_id
            && (int) $market->user_id !== (int) $request->user()->id
            && $available > 0;
        $request->user()->loadMissing(['profile', 'businessProfile']);
        $user = $request->user();
        $profile = $user->profile;
        $business = $user->businessProfile;
        $inspections = $lot ? OrderInspection::query()
            ->whereHas('order', fn ($query) => $query
                ->where('market_id', $market->id)
                ->where('type', 'coffee_exchange_trade')
                ->where(fn ($participants) => $participants
                    ->where('buyer_id', $request->user()->id)
                    ->orWhere('seller_id', $request->user()->id)))
            ->with([
                'order:id,order_number,type,status,market_id',
                'requestedBy:id,first_name,last_name',
                'completedBy:id,first_name,last_name',
            ])
            ->latest('created_at')->get()
            ->map(fn (OrderInspection $inspection): array => [
                'id' => $inspection->id,
                'reference' => $inspection->order?->order_number,
                'status' => $inspection->status,
                'result' => $inspection->result,
                'findings' => $inspection->findings,
                'requested_by' => $inspection->requestedBy?->name,
                'completed_at' => $inspection->completed_at?->toIso8601String(),
                'created_at' => $inspection->created_at?->toIso8601String(),
            ])->values()->all() : [];

        return Inertia::render('Exchange/LotInspectionPage', [
            'listing' => [
                'id' => $market->id,
                'title' => $market->title,
                'description' => $market->description,
                'reference' => $market->lot_code ?: 'Listing #'.$market->id,
                'status' => $market->status,
                'published_at' => $market->created_at?->toDateString(),
                'updated_at' => $market->updated_at?->toDateString(),
                'quantity' => (float) ($market->quantity ?? 0),
                'reserved_quantity' => (float) ($market->reserved_quantity ?? 0),
                'available_quantity' => $available,
                'unit' => $market->unit ?: 'kg',
                'price' => $market->price_per_unit,
                'currency' => $market->currency ?: 'USD',
                'minimum_order_quantity' => $market->minimum_order_quantity,
                'payment_terms' => $market->payment_terms,
                'delivery_terms' => $market->delivery_terms,
                'delivery_location' => $market->delivery_location,
                'available_from' => $market->available_from,
                'delivery_method' => $market->delivery_method,
                'incoterm' => $market->incoterm,
                'seller' => [
                    'name' => $market->user?->name,
                ],
                'is_available_to_buyer' => $isAvailableToBuyer,
            ],
            'lot' => $lot ? [
                'id' => $lot->id,
                'reference' => $lot->lot_number,
                'name' => $lot->lot_name,
                'description' => $lot->description,
                'type' => $inspectionSummary['type'] ?? null,
                'variety' => $lot->variety,
                'grade' => $lot->grade,
                'screen' => $lot->screen,
                'process' => $lot->process,
                'harvest_year' => $lot->year_of_harvest,
                'origin' => $market->origin ?: $lot->origin,
                'region' => $lot->region,
                'altitude' => $lot->altitude,
                'moisture' => $lot->moisture,
                'defects_percentage' => $lot->defects_percentage,
                'quality_score' => $lot->quality_score ?? $market->quality_score,
                'net_weight_kg' => $lot->net_weight_kg,
                'quantity_bags' => $lot->quantity_bags,
                'bag_weight_kg' => $lot->bag_weight_kg,
                'sensory' => $lot->sensoryProfile ? [
                    'aroma' => $lot->sensoryProfile->aroma_score,
                    'acidity' => $lot->sensoryProfile->acidity_score,
                    'body' => $lot->sensoryProfile->body_score,
                    'aftertaste' => $lot->sensoryProfile->aftertaste_score,
                    'fragrance_notes' => $lot->sensoryProfile->fragrance_notes,
                    'flavor_notes' => $lot->sensoryProfile->flavor_notes,
                    'cupping_notes' => $lot->sensoryProfile->cupping_notes,
                ] : null,
                'storage' => ($lot->storageProfile || $lot->warehouse) ? [
                    'warehouse' => $lot->storageProfile?->warehouse,
                    'location' => $lot->storageProfile?->storage_location,
                    'packaging' => $lot->storageProfile?->packaging_type ?: $lot->warehouse?->packaging_spec,
                    'condition' => $lot->storageProfile?->storage_condition ?: $lot->warehouse?->climate_ambient,
                    'recorded_at' => $lot->warehouse?->date_stored?->toDateString(),
                ] : null,
                'batches' => $batches->map(fn ($batch): array => [
                    'reference' => $batch->batch_number,
                    'processing_date' => $batch->processing_date?->toDateString(),
                    'method' => $batch->processing_method,
                    'moisture' => $batch->moisture_content,
                    'screen' => $batch->screen_size,
                    'cup_score' => $batch->cup_score,
                    'storage_location' => $batch->batchStorage?->location,
                    'storage_date' => $batch->batchStorage?->date_stored?->toDateString(),
                    'storage_packaging' => $batch->batchStorage?->packaging_spec,
                ])->values(),
            ] : null,
            'farmDetails' => $farmDetails,
            'farmDetailsRestricted' => $farmDetailsRestricted,
            'traceability' => $timeline->all(),
            'inspections' => $inspections,
            'inspectionNotice' => 'There is no public listing-level inspection report. The private transaction history below is limited to Coffee Exchange trades in which you are a participant.',
            'certifications' => $lot?->sustainabilityVerifications->map(fn ($item): array => [
                'name' => $item->item,
                'description' => $item->description,
                'status' => $item->status,
            ])->values() ?? collect(),
            'documents' => [],
            'cropTypes' => CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->pluck('name'),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
            'canEnquire' => $isAvailableToBuyer,
            'canRequestSample' => $canRequestSample,
            'sampleDefaults' => [
                'recipient_name' => $user->name,
                'organisation' => $business?->business_name,
                'contact_email' => $business?->contact_email ?: $user->email,
                'contact_phone' => $business?->contact_phone ?: $user->telephone,
                'destination_country' => $business?->country ?: $profile?->country,
                'city' => $business?->city ?: $profile?->city,
                'delivery_address' => collect([$business?->address_line_1, $business?->address_line_2])->filter()->implode(', ')
                    ?: collect([$profile?->address_line_1, $profile?->address_line_2])->filter()->implode(', '),
                'postal_code' => $business?->postal_code ?: $profile?->postal_code,
            ],
        ]);
    }
}
