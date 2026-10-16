<?php

namespace App\Helpers;

use App\Models\ShippingConsignment;

/**
 * The single, uniform entry point for every consignment tracking-number
 * search in this app — used by both the "Track Consignment" modal
 * submission and the Consignment Tracker page's own search bar
 * (LogisticsController::consignmentTracker()). Callers call one method
 * and get one normalized result back, instead of orchestrating two
 * separate helpers themselves.
 *
 * Internally it tries the real, database-backed `shipping_consignments`
 * table first (matched on its `reference` column, e.g. "CNG-2026-…" from
 * ShippingConsignmentSeeder), then falls back to the illustrative
 * App\Helpers\ConsignmentTrackerDirectory dataset ("SHP-2026-…" demo refs
 * already seeded in the Logistics Index page's Active Consignment
 * Register) — full shipment telemetry (milestone timeline, corridor
 * waypoints, microclimate sensors, documents) has no backing model in
 * this app yet, so that illustrative data stays the fallback rather than
 * being forced into the real model's shape.
 */
class ConsignmentTrackingHelper
{
    /**
     * Search for a consignment by tracking reference — trimmed,
     * case-insensitive. Returns a normalized result: `type` tells the
     * caller which of `real`/`illustrative` is populated (or neither, on
     * no match / an empty reference).
     *
     * @return array{type: 'real'|'illustrative'|null, real: ?ShippingConsignment, illustrative: ?array<string, mixed>}
     */
    public static function search(string $reference): array
    {
        $reference = trim($reference);

        if ($reference === '') {
            return ['type' => null, 'real' => null, 'illustrative' => null];
        }

        $real = self::searchReal($reference);

        if ($real) {
            return ['type' => 'real', 'real' => $real, 'illustrative' => null];
        }

        $illustrative = ConsignmentTrackerDirectory::find($reference);

        return [
            'type' => $illustrative ? 'illustrative' : null,
            'real' => null,
            'illustrative' => $illustrative,
        ];
    }

    /**
     * @param  array<int, string>  $with  Relations to eager load.
     */
    private static function searchReal(string $reference, array $with = ['lot', 'user', 'originRegion', 'exportPort', 'destinationPort']): ?ShippingConsignment
    {
        return ShippingConsignment::query()
            ->whereRaw('UPPER(reference) = ?', [strtoupper($reference)])
            ->with($with)
            ->first();
    }
}
