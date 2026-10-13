<?php

namespace App\Http\Controllers\Logistics;

use App\Helpers\FreightCostCalculator;
use App\Http\Controllers\Controller;
use App\Http\Resources\LogisticsQuoteRequestResource;
use App\Models\CoffeeGrowingRegion;
use App\Models\PortCongestionStatus;
use App\Models\ShippingPort;
use App\Services\LogisticsQuoteRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request, LogisticsQuoteRequestService $quoteRequests): Response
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

        return Inertia::render('Logistics/Index', [
            'ports' => $congestion,
            'originRegions' => $this->originRegions(),
            'summary' => [
                'port_count' => $congestion->count(),
                'at_risk_count' => $atRiskCount,
                'top_port' => $congestion->first(),
            ],
            'quoteRequests' => LogisticsQuoteRequestResource::collection($quoteRequests->forUser($request->user()))->resolve(),
        ]);
    }

    /**
     * Display the Find Logistics Provider page — carrier discovery, route
     * search, and side-by-side comparison.
     *
     * Real data: origin regions and the active shipping-port directory
     * (both also feed the reused RequestQuoteModal's selects), plus the
     * authenticated user's own quote-request ledger. The provider
     * directory itself and the comparison matrix have no backing model
     * in this app yet, so they stay illustrative — same convention as
     * the Marketplace tab on the main Logistics page.
     */
    public function providers(Request $request, LogisticsQuoteRequestService $quoteRequests): Response
    {
        $ports = ShippingPort::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'country', 'region'])
            ->values();

        return Inertia::render('Logistics/Providers', [
            'originRegions' => $this->originRegions(),
            'ports' => $ports,
            'quoteRequests' => LogisticsQuoteRequestResource::collection($quoteRequests->forUser($request->user()))->resolve(),
        ]);
    }

    /**
     * Active Uganda coffee-growing regions, for the origin-region selects
     * shared by the Logistics dashboard and the Find Provider page.
     *
     * @return Collection<int, array{id: int, label: string}>
     */
    private function originRegions(): Collection
    {
        return CoffeeGrowingRegion::query()
            ->where('country', 'Uganda')
            ->where('status', 'active')
            ->orderBy('region')
            ->get(['id', 'region'])
            ->map(fn (CoffeeGrowingRegion $region): array => ['id' => $region->id, 'label' => $region->region])
            ->values();
    }

    /**
     * Submit a new freight quote request, backed by LogisticsQuoteRequestService.
     */
    public function storeQuoteRequest(Request $request, LogisticsQuoteRequestService $service): RedirectResponse
    {
        $validated = $request->validate([
            'origin_region_id' => ['required', 'integer', 'exists:coffee_growing_regions,id'],
            'origin_detail' => ['required', 'string', 'max:255'],
            'export_port_id' => ['required', 'integer', 'exists:shipping_ports,id'],
            'destination_port_id' => ['required', 'integer', 'different:export_port_id', 'exists:shipping_ports,id'],
            'cargo_description' => ['required', 'string', 'max:255'],
            'net_weight_kg' => ['required', 'integer', 'min:1'],
            'packaging_format' => ['required', 'string', 'max:255'],
            'transport_mode' => ['required', 'string', 'in:ocean,road,rail,air'],
            'target_ship_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->create($request->user(), $validated);

        return back()->with('success', 'Quote request submitted.');
    }

    /**
     * Compute a freight/landed-cost estimate for the Freight Cost
     * Calculator drawer, via App\Helpers\FreightCostCalculator. Pure
     * calculation — nothing here is persisted to the database.
     */
    public function calculateFreightCost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weight_mt' => ['required', 'numeric', 'min:0'],
            'cargo_value' => ['required', 'numeric', 'min:0'],
            'freight_rate' => ['required', 'numeric', 'min:0'],
            'insurance_rate' => ['required', 'numeric', 'min:0'],
            'inland_haulage' => ['required', 'numeric', 'min:0'],
            'thc_docs' => ['required', 'numeric', 'min:0'],
        ]);

        return response()->json(FreightCostCalculator::calculate($validated));
    }
}
