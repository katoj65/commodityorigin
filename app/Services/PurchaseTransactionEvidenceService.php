<?php

namespace App\Services;

use App\Models\PurchaseAgreement;
use App\Models\BusinessMember;
use App\Models\LotBatchFarmCollection;
use Illuminate\Support\Facades\DB;

class PurchaseTransactionEvidenceService
{
    /**
     * Return evidence only for inventory whose creator can be linked to the
     * seller business as its owner or as a representative with one active
     * business membership. Ambiguous member-created stock is omitted.
     *
     * @return array{business_owner_linked: bool, available_kg: float, lots: array<int, array<string, mixed>>}
     */
    public function inventory(PurchaseAgreement $agreement): array
    {
        $agreement->loadMissing(['lotRequest', 'quote.businessProfile']);
        $business = $agreement->quote?->businessProfile;
        if (! $business) {
            return ['business_owner_linked' => false, 'available_kg' => 0.0, 'lots' => []];
        }

        $inventoryUserIds = $business->user_id ? [(int) $business->user_id] : [];
        $members = BusinessMember::query()
            ->where('business_profile_id', $business->id)
            ->where('status', 'active')
            ->get(['user_id']);
        foreach ($members as $member) {
            $activeBusinessCount = BusinessMember::query()
                ->where('user_id', $member->user_id)
                ->where('status', 'active')
                ->distinct('business_profile_id')
                ->count('business_profile_id');
            if ($activeBusinessCount === 1) {
                $inventoryUserIds[] = (int) $member->user_id;
            }
        }
        $inventoryUserIds = array_values(array_unique(array_filter($inventoryUserIds)));
        if ($inventoryUserIds === []) {
            return ['business_owner_linked' => false, 'available_kg' => 0.0, 'lots' => []];
        }

        $request = $agreement->lotRequest;
        $freeQuantity = '(CASE WHEN m.available_quantity IS NOT NULL THEN CASE WHEN m.available_quantity > 0 THEN m.available_quantity ELSE 0 END WHEN (COALESCE(m.quantity,0)-COALESCE(m.reserved_quantity,0)) > 0 THEN COALESCE(m.quantity,0)-COALESCE(m.reserved_quantity,0) ELSE 0 END)';
        $kilograms = "CASE WHEN UPPER(m.unit) IN ('KG','KGS') THEN {$freeQuantity} WHEN UPPER(m.unit) IN ('MT','TONNE','TONNES') THEN ({$freeQuantity})*1000 WHEN UPPER(m.unit) IN ('BAG','BAGS') AND l.bag_weight_kg IS NOT NULL THEN ({$freeQuantity})*l.bag_weight_kg ELSE 0 END";

        $query = DB::table('markets as m')
            ->join('lots as l', 'l.id', '=', 'm.lot_id')
            ->whereIn('m.user_id', $inventoryUserIds)
            ->whereColumn('l.user_id', 'm.user_id')
            ->where('m.status', 'live')
            ->where('m.is_public', true)
            ->whereRaw("LOWER(l.status) NOT IN ('draft','sold','depleted','reserved','archived','cancelled','deleted')")
            ->whereRaw('LOWER(l.variety) = ?', [mb_strtolower((string) $request->crop_type)])
            ->whereRaw("({$kilograms}) > 0");

        if ($request->grade) $query->whereRaw('LOWER(l.grade) = ?', [mb_strtolower($request->grade)]);
        if ($request->screen_size) $query->where('l.screen', 'like', '%'.$request->screen_size.'%');
        if ($request->processing_method) $query->whereRaw('LOWER(l.process) = ?', [mb_strtolower($request->processing_method)]);
        if ($request->origin) $query->where('l.origin', 'like', '%'.$request->origin.'%');

        $rows = $query->selectRaw(
            "l.id, l.lot_number, l.variety, l.grade, l.screen, l.process, l.origin, l.region, l.year_of_harvest, l.net_weight_kg, MAX({$kilograms}) as listed_free_kg"
        )->groupBy('l.id', 'l.lot_number', 'l.variety', 'l.grade', 'l.screen', 'l.process', 'l.origin', 'l.region', 'l.year_of_harvest', 'l.net_weight_kg')
            ->orderBy('l.lot_number')->cursor();

        $availableTotalKg = 0.0;
        $lotRows = [];
        $displayLimited = false;
        foreach ($rows as $row) {
            $listed = (float) $row->listed_free_kg;
            $available = min($listed, $row->net_weight_kg === null ? $listed : (float) $row->net_weight_kg);
            $availableTotalKg += $available;
            if (count($lotRows) < 50) $lotRows[] = [...(array) $row, 'available_kg' => $available];
            else $displayLimited = true;
        }
        $lotIds = array_column($lotRows, 'id');
        $traceByLot = LotBatchFarmCollection::query()
            ->with(['batch:id,batch_number,processing_method', 'farmCollection:id,farm_id,collection_code,collection_date,coffee_type,variety', 'farmCollection.farm:id,name,country,region,district'])
            ->whereIn('lot_id', $lotIds)
            ->whereNotNull('farm_collection_id')
            ->get()
            ->groupBy('lot_id');

        $result = collect($lotRows)->map(function (array $lot) use ($traceByLot): array {
            $trace = $traceByLot->get($lot['id'], collect())->map(function (LotBatchFarmCollection $link): ?array {
                $collection = $link->farmCollection;
                if (! $collection) return null;
                return [
                    'collection_reference' => $collection->collection_code,
                    'collection_date' => $collection->collection_date?->toDateString(),
                    'farm' => $collection->farm?->name,
                    'location' => collect([$collection->farm?->district, $collection->farm?->region, $collection->farm?->country])->filter()->implode(', '),
                    'batch_reference' => $link->batch?->batch_number,
                    'relationship_status' => $link->status,
                ];
            })->filter()->values()->all();

            return [
                'lot_id' => (int) $lot['id'],
                'lot_number' => $lot['lot_number'],
                'coffee_type' => $lot['variety'],
                'grade' => $lot['grade'],
                'screen' => $lot['screen'],
                'processing_method' => $lot['process'],
                'origin' => $lot['origin'],
                'region' => $lot['region'],
                'harvest_year' => $lot['year_of_harvest'],
                'available_kg' => $lot['available_kg'],
                'traceability' => $trace,
            ];
        })->all();

        return [
            'business_owner_linked' => true,
            'available_kg' => $availableTotalKg,
            'display_limited' => $displayLimited,
            'lots' => $result,
        ];
    }
}
