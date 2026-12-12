<?php

namespace App\Services;

use App\Models\BusinessMember;
use App\Models\BusinessProfile;
use App\Models\LotRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuyerRequestInventoryMatcher
{
    /**
     * Find seller businesses whose verified published inventory can cover
     * the requested quantity. Inventory is streamed from SQL, grouped by
     * seller and physical lot, so duplicate listings of the same lot do not
     * inflate availability.
     *
     * @return Collection<int, array{business: BusinessProfile, recipient: ?string, available_kg: float, seller_user_ids: list<int>}>
     */
    public function matchingBusinesses(LotRequest $request): Collection
    {
        // available_quantity is already the free-to-sell amount. Only use
        // reserved_quantity when falling back to a legacy row with no
        // available_quantity value.
        $listedQuantity = '(CASE
            WHEN m.available_quantity IS NOT NULL THEN CASE WHEN m.available_quantity > 0 THEN m.available_quantity ELSE 0 END
            WHEN (COALESCE(m.quantity, 0) - COALESCE(m.reserved_quantity, 0)) > 0 THEN COALESCE(m.quantity, 0) - COALESCE(m.reserved_quantity, 0)
            ELSE 0
        END)';
        $quantityInKg = "CASE
            WHEN UPPER(m.unit) IN ('KG', 'KGS') THEN {$listedQuantity}
            WHEN UPPER(m.unit) IN ('MT', 'TONNE', 'TONNES') THEN ({$listedQuantity}) * 1000
            WHEN UPPER(m.unit) IN ('BAG', 'BAGS') AND l.bag_weight_kg IS NOT NULL THEN ({$listedQuantity}) * l.bag_weight_kg
            ELSE 0
        END";

        $query = DB::table('markets as m')
            ->join('lots as l', 'l.id', '=', 'm.lot_id')
            ->where('m.status', 'live')
            ->where('m.is_public', true)
            ->whereNotNull('m.user_id')
            ->whereRaw("LOWER(l.status) NOT IN ('draft', 'sold', 'depleted', 'reserved', 'archived', 'cancelled', 'deleted')")
            // A lot's creator is the inventory owner in the existing model.
            ->whereColumn('m.user_id', 'l.user_id')
            // Existing lots use `variety` for the coffee type (Arabica or
            // Robusta). The schema has no separate cultivar field, so do not
            // pretend the buyer's optional cultivar preference was matched.
            ->whereRaw('LOWER(l.variety) = ?', [mb_strtolower($request->crop_type)])
            ->whereRaw("({$quantityInKg}) > 0");

        if ($request->grade) {
            $query->whereRaw('LOWER(l.grade) = ?', [mb_strtolower($request->grade)]);
        }
        if ($request->screen_size) {
            $query->where('l.screen', 'like', '%'.$request->screen_size.'%');
        }
        if ($request->processing_method) {
            $query->whereRaw('LOWER(l.process) = ?', [mb_strtolower($request->processing_method)]);
        }
        if ($request->origin) {
            $query->where('l.origin', 'like', '%'.$request->origin.'%');
        }

        $lotStocks = $query
            ->selectRaw("m.user_id, l.id as lot_id, CASE WHEN MAX({$quantityInKg}) > COALESCE(l.net_weight_kg, MAX({$quantityInKg})) THEN COALESCE(l.net_weight_kg, MAX({$quantityInKg})) ELSE MAX({$quantityInKg}) END as available_kg")
            ->groupBy('m.user_id', 'l.id', 'l.net_weight_kg')
            ->orderBy('m.user_id')
            ->orderBy('l.id')
            ->cursor();

        $stockBySeller = [];
        foreach ($lotStocks as $row) {
            $stockBySeller[(int) $row->user_id] = ($stockBySeller[(int) $row->user_id] ?? 0) + (float) $row->available_kg;
        }

        if ($stockBySeller === []) {
            return collect();
        }

        $sellerIds = array_keys($stockBySeller);
        $businessesByOwner = BusinessProfile::query()
            ->with('user:id,email')
            ->whereIn('user_id', $sellerIds)
            ->get()
            ->keyBy('user_id');

        $memberBusinessGroups = BusinessMember::query()
            ->with('businessProfile.user:id,email')
            ->whereIn('user_id', $sellerIds)
            ->where('status', 'active')
            ->get()
            ->groupBy('user_id');

        $stockByBusiness = [];
        foreach ($stockBySeller as $sellerId => $availableKg) {
            $business = $businessesByOwner->get($sellerId);

            if (! $business) {
                $memberships = $memberBusinessGroups->get($sellerId, collect())
                    ->pluck('businessProfile')
                    ->filter()
                    ->unique('id')
                    ->values();

                // The inventory schema stores its creator user, not a
                // business id. Do not guess when a member belongs to more
                // than one business.
                $business = $memberships->count() === 1 ? $memberships->first() : null;
            }

            if (! $business) {
                continue;
            }

            $stockByBusiness[$business->id] ??= ['business' => $business, 'available_kg' => 0.0, 'seller_user_ids' => []];
            $stockByBusiness[$business->id]['available_kg'] += $availableKg;
            $stockByBusiness[$business->id]['seller_user_ids'][] = (int) $sellerId;
        }

        $requestedKg = (float) $request->quantity * (strtolower($request->unit) === 'mt' ? 1000 : 1);

        return collect($stockByBusiness)
            ->map(function (array $match): ?array {
                $business = $match['business'];
                $recipient = filter_var($business->contact_email, FILTER_VALIDATE_EMAIL)
                    ? $business->contact_email
                    : $business->user?->email;

                $match['seller_user_ids'] = array_values(array_unique($match['seller_user_ids']));

                return [...$match, 'recipient' => filter_var($recipient, FILTER_VALIDATE_EMAIL) ? $recipient : null];
            })
            ->filter(fn (?array $match): bool => $match !== null && $match['available_kg'] >= $requestedKg)
            ->values();
    }
}
