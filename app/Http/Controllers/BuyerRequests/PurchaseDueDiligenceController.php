<?php

namespace App\Http\Controllers\BuyerRequests;

use App\Http\Controllers\Controller;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseDueDiligenceChecklistItem;
use App\Models\PurchaseDueDiligenceReview;
use App\Models\PurchaseDueDiligenceReviewItem;
use App\Models\PurchaseTransactionDocument;
use App\Services\PurchaseDueDiligenceService;
use App\Services\PurchaseTransactionEvidenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PurchaseDueDiligenceController extends Controller
{
    public function __construct(
        private readonly PurchaseDueDiligenceService $reviews,
        private readonly PurchaseTransactionEvidenceService $evidence,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $agreements = PurchaseAgreement::query()
            ->with(['lotRequest.businessProfile', 'quote.businessProfile', 'dueDiligenceReview'])
            ->whereIn('status', ['fully_signed', 'pending_due_diligence', 'awaiting_information', 'due_diligence_approved', 'acknowledged', 'rejected'])
            ->latest('fully_signed_at')
            ->paginate(20);

        return Inertia::render('Admin/PurchaseTransactions/Index', [
            'agreements' => $agreements->through(fn (PurchaseAgreement $agreement): array => [
                'id' => $agreement->id,
                'reference' => $agreement->agreement_reference,
                'version' => $agreement->version,
                'status' => $agreement->status,
                'request_number' => $agreement->lotRequest?->request_number,
                'coffee_type' => $agreement->lotRequest?->crop_type,
                'buyer' => $agreement->lotRequest?->businessProfile?->business_name,
                'seller' => $agreement->quote?->businessProfile?->business_name,
                'signed_at' => $agreement->fully_signed_at?->toIso8601String(),
                'review_status' => $agreement->dueDiligenceReview?->status,
            ]),
            'checklistItems' => PurchaseDueDiligenceChecklistItem::query()->orderBy('sort_order')->get(['id', 'name', 'description', 'is_active', 'sort_order']),
        ]);
    }

    public function show(PurchaseAgreement $agreement): Response
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $agreement->load([
            'lotRequest.businessProfile', 'lotRequest.createdBy', 'quote.businessProfile', 'quote.versions.submittedBy',
            'signatures.businessProfile', 'signatures.signer', 'dueDiligenceReview.items', 'dueDiligenceReview.reviewedBy',
            'documents.businessProfile', 'documents.uploader', 'acknowledgement.administrator',
            'lotRequest.activity.actor', 'lotRequest.activity.businessProfile',
        ]);

        return Inertia::render('Admin/PurchaseTransactions/Show', [
            'agreement' => [
                'id' => $agreement->id,
                'reference' => $agreement->agreement_reference,
                'version' => $agreement->version,
                'status' => $agreement->status,
                'data' => $agreement->agreement_data,
                'hash' => $agreement->agreement_hash,
                'signed_hash' => $agreement->signed_document_hash,
                'document_url' => route('buyer-requests.agreements.document', [$agreement->lot_request_id, $agreement->id]),
                'request' => [
                    'id' => $agreement->lotRequest?->id,
                    'reference' => $agreement->lotRequest?->request_number,
                    'status' => $agreement->lotRequest?->status,
                    'buyer_user_id' => $agreement->lotRequest?->user_id,
                    'buyer_business' => $agreement->lotRequest?->businessProfile?->business_name,
                ],
                'quote' => [
                    'id' => $agreement->quote?->id,
                    'business_profile_id' => $agreement->quote?->business_profile_id,
                    'seller_business' => $agreement->quote?->businessProfile?->business_name,
                    'quantity' => (float) $agreement->quote?->quantity,
                    'unit' => $agreement->quote?->unit,
                    'unit_price' => (float) $agreement->quote?->unit_price,
                    'currency' => $agreement->quote?->currency,
                    'versions' => $agreement->quote?->versions->map(fn ($version): array => [
                        'version' => $version->version,
                        'status' => $version->status,
                        'data' => $version->quote_data,
                        'submitted_by' => $version->submittedBy?->name,
                        'submitted_at' => $version->submitted_at?->toIso8601String(),
                    ])->values(),
                ],
                'signatures' => $agreement->signatures->map(fn ($signature): array => [
                    'party_role' => $signature->party_role,
                    'business' => $signature->businessProfile?->business_name,
                    'signer' => $signature->signer_name,
                    'title' => $signature->signer_title,
                    'method' => $signature->signature_method,
                    'signed_at' => $signature->signed_at?->toIso8601String(),
                    'hash' => $signature->agreement_hash,
                ])->values(),
                'review' => $agreement->dueDiligenceReview ? [
                    'id' => $agreement->dueDiligenceReview->id,
                    'status' => $agreement->dueDiligenceReview->status,
                    'review_notes' => $agreement->dueDiligenceReview->review_notes,
                    'request_message' => $agreement->dueDiligenceReview->request_message,
                    'requested_from_role' => $agreement->dueDiligenceReview->requested_from_role,
                    'rejection_reason' => $agreement->dueDiligenceReview->rejection_reason,
                    'items' => $agreement->dueDiligenceReview->items->map(fn ($item): array => [
                        'id' => $item->id, 'name' => $item->checklist_name, 'status' => $item->status, 'notes' => $item->notes,
                    ])->values(),
                ] : null,
                'documents' => $agreement->documents->map(fn (PurchaseTransactionDocument $document): array => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'category' => $document->category,
                    'description' => $document->description,
                    'original_name' => $document->original_name,
                    'business' => $document->businessProfile?->business_name,
                    'uploaded_by' => $document->uploader?->name,
                    'created_at' => $document->created_at?->toIso8601String(),
                    'download_url' => route('admin.buyer-transactions.documents.download', [$agreement->id, $document->id]),
                ])->values(),
                'acknowledgement' => $agreement->acknowledgement ? [
                    'reference' => $agreement->acknowledgement->transaction_reference,
                    'administrator' => $agreement->acknowledgement->administrator?->name,
                    'acknowledged_at' => $agreement->acknowledgement->acknowledged_at?->toIso8601String(),
                    'review_notes' => $agreement->acknowledgement->review_notes,
                ] : null,
            ],
            'missingFields' => app(\App\Services\PurchaseAgreementService::class)->missingRequiredFields($agreement),
            'inventoryEvidence' => $this->evidence->inventory($agreement),
            'checklistItems' => PurchaseDueDiligenceChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'description']),
            'canStartReview' => in_array($agreement->status, ['pending_due_diligence', 'awaiting_information'], true),
        ]);
    }

    public function start(PurchaseAgreement $agreement, Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $this->reviews->start($agreement, $request->user());
        return back()->with('success', 'Due diligence review started.');
    }

    public function resume(PurchaseAgreement $agreement, Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $this->reviews->resume($agreement, $request->user());
        return back()->with('success', 'Due diligence review resumed.');
    }

    public function updateItem(Request $request, PurchaseAgreement $agreement, PurchaseDueDiligenceReviewItem $item): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $review = $agreement->dueDiligenceReview()->firstOrFail();
        $data = $request->validate(['status' => ['required', 'in:pending,verified,failed,not_applicable'], 'notes' => ['nullable', 'string', 'max:3000']]);
        $this->reviews->updateItem($review, $item, $request->user(), $data['status'], $data['notes'] ?? null);
        return back()->with('success', 'Checklist item updated.');
    }

    public function requestInformation(Request $request, PurchaseAgreement $agreement): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate(['party_role' => ['required', 'in:buyer,seller'], 'message' => ['required', 'string', 'min:5', 'max:3000']]);
        $this->reviews->requestInformation($agreement, $request->user(), $data['party_role'], $data['message']);
        return back()->with('success', 'Additional information requested from the selected party.');
    }

    public function approve(Request $request, PurchaseAgreement $agreement): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:5000']]);
        $this->reviews->approve($agreement, $request->user(), $data['review_notes'] ?? null);
        return back()->with('success', 'Due diligence approved. The transaction can now be acknowledged.');
    }

    public function reject(Request $request, PurchaseAgreement $agreement): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:5000']]);
        $this->reviews->reject($agreement, $request->user(), $data['reason']);
        return back()->with('success', 'Due diligence rejected with a recorded reason.');
    }

    public function acknowledge(Request $request, PurchaseAgreement $agreement): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:5000']]);
        $ack = $this->reviews->acknowledge($agreement, $request->user(), $data['review_notes'] ?? null);
        return back()->with('success', 'Transaction acknowledged as '.$ack->transaction_reference.'.');
    }

    public function storeDocument(Request $request, PurchaseAgreement $agreement): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:3000'],
            'business_profile_id' => ['nullable', 'integer', 'exists:business_profiles,id'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv', 'max:20480'],
        ]);
        $partyBusinessIds = array_filter([
            $agreement->lotRequest?->business_profile_id,
            $agreement->quote?->business_profile_id,
        ]);
        abort_if(! empty($data['business_profile_id']) && ! in_array((int) $data['business_profile_id'], array_map('intval', $partyBusinessIds), true), 422, 'Supporting documents can only be associated with a transaction party.');
        $file = $request->file('file');
        $path = $file->store('purchase-transactions/'.$agreement->lot_request_id, 'local');
        if (! $path) return back()->withErrors(['file' => 'The document could not be stored.']);
        try {
            PurchaseTransactionDocument::query()->create([
                'lot_request_id' => $agreement->lot_request_id,
                'purchase_agreement_id' => $agreement->id,
                'business_profile_id' => $data['business_profile_id'] ?? null,
                'uploaded_by_user_id' => $request->user()->id,
                'title' => $data['title'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'storage_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        return back()->with('success', 'Supporting document uploaded securely.');
    }

    public function downloadDocument(PurchaseAgreement $agreement, PurchaseTransactionDocument $document): StreamedResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        abort_unless((int) $document->purchase_agreement_id === (int) $agreement->id, 404);
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);
        return Storage::disk('local')->download($document->storage_path, $document->original_name, ['Content-Type' => $document->mime_type ?: 'application/octet-stream']);
    }

    public function createChecklistItem(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', PurchaseDueDiligenceReview::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000']]);
        $this->reviews->createChecklistItem($data);
        return back()->with('success', 'Due diligence checklist item added for future reviews.');
    }
}
