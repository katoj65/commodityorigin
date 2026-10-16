<?php

namespace App\Http\Controllers\Logistics;

use App\Helpers\FreightCostCalculator;
use App\Helpers\LogisticsProviderDirectory;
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
     * (both also feed the reused RequestQuoteModal's selects and the
     * search panel), plus the authenticated user's own quote-request
     * ledger. The provider directory (App\Helpers\LogisticsProviderDirectory)
     * has no backing model in this app yet, so it stays illustrative —
     * same convention as the Marketplace tab on the main Logistics page
     * — but now lives behind a helper so the initial load and the
     * search-panel filter share one source of truth.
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
            'providers' => LogisticsProviderDirectory::all(),
            'quoteRequests' => LogisticsQuoteRequestResource::collection($quoteRequests->forUser($request->user()))->resolve(),
        ]);
    }

    /**
     * Filter the provider directory from the Find Provider page's search
     * panel. Pure read/filter — nothing persisted. See
     * LogisticsProviderDirectory::search() for which criteria actually
     * narrow results versus which are collected for a realistic form but
     * not yet differentiated in the illustrative data.
     */
    public function searchProviders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_port_id' => ['nullable', 'integer', 'exists:shipping_ports,id'],
            'transport_mode' => ['nullable', 'string', 'in:multimodal,ocean,road,air'],
        ]);

        $destinationPortCode = isset($validated['destination_port_id'])
            ? ShippingPort::query()->whereKey($validated['destination_port_id'])->value('code')
            : null;

        return response()->json([
            'providers' => LogisticsProviderDirectory::search([
                'destination_port_code' => $destinationPortCode,
                'transport_mode' => $validated['transport_mode'] ?? null,
            ]),
        ]);
    }

    /**
     * Display the Consignment Tracker page — reached by submitting the
     * "Track Consignment" modal (Index.vue / Providers.vue), or the
     * page's own search bar, which both redirect here with ?tracking=.
     *
     * Static-mockup pass: this intentionally makes no database query at
     * all. `tracking` is passed straight through as the raw string the
     * user searched for; the Vue page matches it against its own local
     * dummy dataset (the exact-content port of the uploaded "Consignment
     * Tracker" mockup) and renders entirely client-side. No helper, no
     * model, no Eloquent call — on purpose, for this pass. Real,
     * database-backed search (App\Helpers\ConsignmentTrackingHelper /
     * App\Models\ShippingConsignment) exists and works, but is
     * deliberately not wired into this route yet.
     */
    public function consignmentTracker(Request $request): Response
    {
        $validated = $request->validate([
            'tracking' => ['nullable', 'string', 'max:100'],
        ]);

        return Inertia::render('Logistics/ConsignmentTracker', [
            'tracking' => $validated['tracking'] ?? null,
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
