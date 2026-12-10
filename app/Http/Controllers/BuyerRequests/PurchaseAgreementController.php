<?php

namespace App\Http\Controllers\BuyerRequests;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\LotRequest;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseTransactionDocument;
use App\Services\BusinessAccessService;
use App\Services\PurchaseAgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PurchaseAgreementController extends Controller
{
    public function __construct(
        private readonly PurchaseAgreementService $agreements,
        private readonly BusinessAccessService $businessAccess,
    ) {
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
        return back()->with('success', 'Agreement terms saved. Missing required fields are shown before signing.');
    }

    public function sign(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): RedirectResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        $data = $request->validate([
            'party_role' => ['required', 'in:buyer,seller'],
            'business_profile_id' => ['nullable', 'integer', 'exists:business_profiles,id'],
            'signer_name' => ['required', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:120'],
            'signature_representation' => ['required', 'string', 'max:255'],
            'consent_to_sign' => ['accepted'],
        ]);
        $business = $this->businessForSignature($request, $lotRequest, $agreement, $data['party_role'], $data['business_profile_id'] ?? null);
        Gate::authorize('sign', [$agreement, $data['party_role'], $business]);

        $user = $request->user();
        $userName = trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: $user->name;
        abort_unless(mb_strtolower(trim($data['signer_name'])) === mb_strtolower(trim($userName)), 403, 'The signer name must match the authenticated account.');
        $this->agreements->sign($agreement, $user, $business, $data['party_role'], [
            ...$data,
            // Laravel's `accepted` rule accepts HTML form values such as "1";
            // normalize it for the domain service's strict consent check.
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
        return back()->with('success', 'Agreement version superseded and sent back for controlled quotation changes.');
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

    public function storeRequestedDocument(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): RedirectResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        Gate::authorize('view', $agreement);
        abort_unless(in_array($agreement->status, ['awaiting_information', 'pending_due_diligence'], true), 409);

        $review = $agreement->dueDiligenceReview()->firstOrFail();
        $role = $this->partyRoleFor($request, $lotRequest, $agreement);
        abort_unless($review->status === 'awaiting_information' && $review->requested_from_role === $role, 403, 'Additional information has not been requested from your party.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:3000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv', 'max:20480'],
        ]);
        $business = $role === 'buyer' ? $lotRequest->businessProfile : $agreement->quote?->businessProfile;
        abort_unless($business && $this->businessAccess->canManage($request->user(), $business), 403);

        $file = $request->file('file');
        $path = $file->store('purchase-transactions/'.$lotRequest->id, 'local');
        abort_unless($path, 500, 'The document could not be stored.');
        try {
            PurchaseTransactionDocument::query()->create([
                'lot_request_id' => $lotRequest->id,
                'purchase_agreement_id' => $agreement->id,
                'business_profile_id' => $business->id,
                'uploaded_by_user_id' => $request->user()->id,
                'title' => $data['title'], 'category' => $data['category'],
                'description' => $data['description'] ?? null, 'storage_path' => $path,
                'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Requested supporting document uploaded securely.');
    }

    public function downloadPartyDocument(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement, PurchaseTransactionDocument $document): StreamedResponse
    {
        $this->ensureRequestAgreement($lotRequest, $agreement);
        abort_unless((int) $document->purchase_agreement_id === (int) $agreement->id && (int) $document->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('view', $agreement);
        if (! $request->user()->isAdmin()) {
            $role = $this->partyRoleFor($request, $lotRequest, $agreement);
            $business = $role === 'buyer' ? $lotRequest->businessProfile : $agreement->quote?->businessProfile;
            abort_unless($document->business_profile_id === null || (int) $document->business_profile_id === (int) $business?->id, 403);
        }
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);
        return Storage::disk('local')->download($document->storage_path, $document->original_name, ['Content-Type' => $document->mime_type ?: 'application/octet-stream']);
    }

    private function partyRoleFor(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement): string
    {
        $user = $request->user();
        $requestCreatorId = (int) ($lotRequest->user_id ?? $lotRequest->created_by_user_id);
        if ($lotRequest->businessProfile && ($requestCreatorId === (int) $user->id
            || (! $user->isAdmin() && $this->businessAccess->canManage($user, $lotRequest->businessProfile)))) return 'buyer';
        $sellerBusiness = $agreement->quote?->businessProfile;
        if (! $user->isAdmin() && $sellerBusiness
            && $this->businessAccess->canManage($user, $sellerBusiness)
            && $lotRequest->participations()->where('business_profile_id', $sellerBusiness->id)->whereIn('status', ['interested', 'quoted'])->exists()) return 'seller';
        abort(403);
    }

    private function ensureRequestAgreement(LotRequest $request, PurchaseAgreement $agreement): void
    {
        abort_unless((int) $agreement->lot_request_id === (int) $request->id, 404);
    }

    private function businessForSignature(Request $request, LotRequest $lotRequest, PurchaseAgreement $agreement, string $role, ?int $businessId): BusinessProfile
    {
        if ($role === 'buyer') {
            $business = $lotRequest->businessProfile;
            abort_unless($business && (! $businessId || (int) $businessId === (int) $business->id), 403);
            $creatorId = (int) ($lotRequest->user_id ?? $lotRequest->created_by_user_id);
            $isRequestCreator = $creatorId === (int) $request->user()->id;
            $isAuthorisedBusinessRepresentative = ! $request->user()->isAdmin() && $this->businessAccess->canManage($request->user(), $business);
            abort_unless(($isRequestCreator || $isAuthorisedBusinessRepresentative)
                && $this->businessAccess->canManage($request->user(), $business), 403);
            return $business;
        }

        $sellerProfile = $agreement->quote?->businessProfile;
        abort_unless($sellerProfile && (! $businessId || (int) $businessId === (int) $sellerProfile->id), 403);
        abort_unless(! $request->user()->isAdmin()
            && $this->businessAccess->canManage($request->user(), $sellerProfile)
            && $lotRequest->participations()->where('business_profile_id', $sellerProfile->id)->whereIn('status', ['interested', 'quoted'])->exists(), 403);
        return $sellerProfile;
    }
}
