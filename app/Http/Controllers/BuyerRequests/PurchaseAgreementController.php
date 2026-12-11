<?php

namespace App\Http\Controllers\BuyerRequests;

use App\Http\Controllers\Controller;
use App\Models\LotRequest;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseTransactionDocument;
use App\Services\PurchaseAgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseAgreementController extends Controller
{
    public function __construct(private readonly PurchaseAgreementService $agreements)
    {
    }

    public function updateTerms(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): RedirectResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        Gate::authorize('updateTerms', $agreement);
        $terms = $request->validate([
            'buyer_responsibilities' => ['nullable', 'string', 'max:5000'],
            'seller_responsibilities' => ['nullable', 'string', 'max:5000'],
            'compliance_requirements' => ['nullable', 'string', 'max:5000'],
            'governing_law' => ['nullable', 'string', 'max:2000'],
            'dispute_resolution' => ['nullable', 'string', 'max:3000'],
        ]);
        $this->agreements->updateTerms($agreement, $terms, $request->user());

        return back()->with('success', 'Agreement terms saved. Both parties can review them before signing.');
    }

    public function sign(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): RedirectResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        $data = $request->validate([
            'party_role' => ['required', 'in:buyer,seller'],
            'signer_name' => ['required', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:120'],
            'signature_representation' => ['required', 'string', 'max:255'],
            'consent_to_sign' => ['accepted'],
        ]);
        Gate::authorize('sign', [$agreement, $data['party_role']]);

        $user = $request->user();
        $userName = trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: $user->name;
        abort_unless(mb_strtolower(trim($data['signer_name'])) === mb_strtolower(trim($userName)), 403, 'The signer name must match the authenticated account.');

        $this->agreements->sign($agreement, $user, $data['party_role'], [
            ...$data,
            'consent_to_sign' => true,
            'audit_metadata' => [
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            ],
        ]);

        return back()->with('success', 'Your signature was recorded against this agreement version.');
    }

    public function requestChanges(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): RedirectResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        Gate::authorize('requestChanges', $agreement);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:3000']]);
        $this->agreements->requestChanges($agreement, $request->user(), $data['message']);

        return back()->with('success', 'The agreement version was preserved and sent back for quotation changes.');
    }

    public function download(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): StreamedResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        Gate::authorize('view', $agreement);
        $signed = filled($agreement->signed_document_path);
        $path = $signed ? $agreement->signed_document_path : $agreement->agreement_document_path;
        $expected = $signed ? $agreement->signed_document_hash : $agreement->agreement_hash;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $actual = hash('sha256', Storage::disk('local')->get($path));
        abort_unless($expected && hash_equals($expected, $actual), 409, 'Document integrity check failed.');

        return Storage::disk('local')->download($path, $agreement->agreement_reference.'-v'.$agreement->version.($signed ? '-signed' : '').'.html', ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function downloadPartyDocument(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement, PurchaseTransactionDocument $document): StreamedResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        abort_unless((int) $document->purchase_agreement_id === (int) $agreement->id && (int) $document->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('view', $agreement);
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);

        return Storage::disk('local')->download($document->storage_path, $document->original_name, ['Content-Type' => $document->mime_type ?: 'application/octet-stream']);
    }

    private function ensureRequestAgreement(LotRequest $request, PurchaseAgreement $agreement): void
    {
        abort_unless((int) $agreement->lot_request_id === (int) $request->id, 404);
    }
}
