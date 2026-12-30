<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SellerSettlement;
use App\Services\DemoSettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DemoSettlementController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return Inertia::render('Admin/DemoSettlements/Index', [
            'paymentSummary' => Payment::query()
                ->where('is_demo', true)
                ->selectRaw('currency, status, COUNT(*) as count, SUM(amount) as amount')
                ->groupBy('currency', 'status')
                ->orderBy('currency')
                ->get(),
            'settlementSummary' => SellerSettlement::query()
                ->where('is_demo', true)
                ->selectRaw('currency, status, COUNT(*) as count, SUM(amount) as amount')
                ->groupBy('currency', 'status')
                ->orderBy('currency')
                ->get(),
            'scheduledSettlementCount' => SellerSettlement::query()->where('is_demo', true)->where('status', 'scheduled')->count(),
            'eligibleSettlementCount' => SellerSettlement::query()->where('is_demo', true)->where('status', 'scheduled')->where('scheduled_at', '<=', now())->count(),
            'settlements' => SellerSettlement::query()
                ->where('is_demo', true)
                ->with(['seller:id,first_name,last_name', 'payment:id,reference,buyer_id,amount,currency,confirmed_at,is_demo', 'payment.buyer:id,first_name,last_name', 'order:id,order_reference,buyer_id,seller_id,total_amount,currency,status'])
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    public function simulate(Request $request, DemoSettlementService $settlements): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $validated = $request->validate(['confirm_demo_only' => ['required', 'accepted']]);
        $processed = $settlements->processDue();

        return back()->with('success', "{$processed} eligible demo settlement(s) processed. Settlements before their deadline remain scheduled; no real funds were transferred.");
    }
}
