<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LotBatch;
use App\Services\LotBatchReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LotBatchReconciliationController extends Controller
{
    public function index(Request $request, LotBatchReconciliationService $reviews): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $filters = $request->validate([
            'batch' => ['nullable', 'string', 'max:80'],
            'lot' => ['nullable', 'string', 'max:80'],
            'review_status' => ['nullable', 'in:all,reviewed,unreviewed'],
            'conflict_status' => ['nullable', 'in:all,duplicate_batch,batch_overallocated,lot_overallocated'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        return Inertia::render('Admin/LotBatchReconciliation/Index', [
            'relationships' => $reviews->paginate($filters, 25),
            'filters' => [
                'batch' => $filters['batch'] ?? '',
                'lot' => $filters['lot'] ?? '',
                'review_status' => $filters['review_status'] ?? 'all',
                'conflict_status' => $filters['conflict_status'] ?? 'all',
            ],
        ]);
    }

    public function decide(Request $request, LotBatch $lotBatch, LotBatchReconciliationService $reviews): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:confirm_valid,investigate,correction_approved,removal_approved'],
            'reason' => ['required', 'string', 'min:8', 'max:2000'],
            'confirmed' => ['required', 'accepted'],
            'proposed_allocation_kg' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        $reviews->recordDecision(
            $lotBatch,
            (int) $request->user()->id,
            $validated['decision'],
            $validated['reason'],
            (bool) $validated['confirmed'],
            $validated['proposed_allocation_kg'] ?? null,
        );

        return back()->with('success', 'Reconciliation review recorded. Historical allocation values were not changed.');
    }
}
