<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\CoffeeGrowingRegion;
use App\Models\PortCongestionStatus;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsController extends Controller
{
    /**
     * Display the Logistics Intelligence dashboard — corridor comparison,
     * freight/landed-cost calculator, and port congestion telemetry.
     *
     * Port congestion data (the KPI card, the port dwell-time benchmarks,
     * and the full disruption intelligence table) is real, sourced from
     * `port_congestion_status`/`shipping_ports`. The route-engine corridor
     * comparison and freight calculator are interactive planning tools —
     * same as the uploaded mockup's own client-side math — not a claim of
     * live carrier data. The connected-shipments list and the logistics
     * service-provider directory have no backing model yet in this app,
     * so they stay illustrative, same convention as Purchase/PurchasePage.
     */
    public function index(): Response
    {
        $congestion = PortCongestionStatus::query()
            ->with('shippingPort')
            ->orderBy('priority')
            ->get()
            ->filter(fn (PortCongestionStatus $status) => $status->shippingPort !== null)
            ->map(fn (PortCongestionStatus $status): array => [
                'id' => $status->shipping_port_id,
                'name' => $status->shippingPort->name,
                'code' => $status->shippingPort->code,
                'country' => $status->shippingPort->country,
                'region' => $status->shippingPort->region,
                'congestion_level' => $status->congestion_level,
                'average_wait_days' => $status->average_wait_days !== null ? (float) $status->average_wait_days : null,
                'vessels_waiting' => $status->vessels_waiting,
                'notes' => $status->notes,
                'reported_at' => optional($status->reported_at)->diffForHumans(),
            ])
            ->values();

        $atRiskCount = $congestion->whereIn('congestion_level', ['high', 'severe'])->count();

        $origins = CoffeeGrowingRegion::query()
            ->where('country', 'Uganda')
            ->where('status', 'active')
            ->orderBy('region')
            ->get(['id', 'region'])
            ->map(fn (CoffeeGrowingRegion $region): array => ['id' => $region->id, 'label' => $region->region])
            ->values();

        return Inertia::render('Logistics/Index', [
            'ports' => $congestion,
            'originRegions' => $origins,
            'summary' => [
                'port_count' => $congestion->count(),
                'at_risk_count' => $atRiskCount,
                'top_port' => $congestion->first(),
            ],
        ]);
    }
}
