<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\LotRequestQuoteVersion;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseAgreementSignature;
use App\Models\PurchaseDueDiligenceChecklistItem;
use App\Models\PurchaseDueDiligenceReview;
use App\Models\PurchaseDueDiligenceReviewItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseAgreementService
{
    public function __construct(private readonly LotRequestActivityService $activity)
    {
    }

    public function createFromApprovedQuote(LotRequest $request, LotRequestQuote $quote, User $actor): PurchaseAgreement
    {
        $createdPath = null;
        try {
            $agreement = DB::transaction(function () use ($request, $quote, $actor, &$createdPath): PurchaseAgreement {
                $lockedRequest = LotRequest::query()->lockForUpdate()->with('businessProfile')->findOrFail($request->id);
                $lockedQuote = LotRequestQuote::query()->lockForUpdate()->with('businessProfile')->findOrFail($quote->id);
                if ((int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id || $lockedQuote->status !== 'approved') {
                    throw ValidationException::withMessages(['agreement' => 'Only the buyer-approved quotation can produce an agreement.']);
                }
                $requestCreatorId = $lockedRequest->user_id ?? $lockedRequest->created_by_user_id;
                if ($requestCreatorId === null || (int) $requestCreatorId !== (int) $actor->id
                    || (int) $lockedRequest->business_profile_id === (int) $lockedQuote->business_profile_id
                    || ! $lockedRequest->participations()
                        ->where('business_profile_id', $lockedQuote->business_profile_id)
                        ->where('status', 'quoted')
                        ->exists()) {
                    throw ValidationException::withMessages(['agreement' => 'The approved quotation must belong to a separate, participating business and be approved by the request creator.']);
                }
                if (! $lockedRequest->businessProfile || ! $lockedQuote->businessProfile) {
                    throw ValidationException::withMessages(['agreement' => 'Buyer and seller business records are required before preparing an agreement.']);
                }

                $version = (int) $lockedRequest->purchaseAgreements()->max('version') + 1;
                $previous = $lockedRequest->purchaseAgreements()->latest('version')->first();
                if ($previous && ! in_array($previous->status, ['superseded', 'cancelled'], true)) {
                    if ($previous->signatures()->exists()) {
                        $previous->update(['status' => 'superseded', 'superseded_at' => now()]);
                    } else {
                        $previous->update(['status' => 'superseded', 'superseded_at' => now()]);
                    }
                }

                $quoteVersion = LotRequestQuoteVersion::query()
                    ->where('lot_request_quote_id', $lockedQuote->id)
                    ->where('version', $lockedQuote->current_version)
                    ->firstOrFail();
                $data = $this->snapshot($lockedRequest, $lockedQuote);
                $agreement = PurchaseAgreement::query()->create([
                    'lot_request_id' => $lockedRequest->id,
                    'lot_request_quote_id' => $lockedQuote->id,
                    'lot_request_quote_version_id' => $quoteVersion->id,
                    'previous_agreement_id' => $previous?->id,
                    'agreement_reference' => $this->newReference(),
                    'version' => $version,
                    'status' => 'draft',
                    'agreement_data' => $data,
                    'generated_by_user_id' => $actor->id,
                    'generated_at' => now(),
                ]);

                $html = $this->renderDocument($agreement, []);
                $path = 'purchase-agreements/'.$lockedRequest->id.'/'.$agreement->agreement_reference.'-v'.$version.'.html';
                if (! Storage::disk('local')->put($path, $html)) {
                    throw new \RuntimeException('The purchase agreement document could not be stored.');
                }
                $createdPath = $path;
                $agreement->update([
                    'agreement_document_path' => $path,
                    'agreement_hash' => hash('sha256', $html),
                    'status' => 'awaiting_buyer_signature',
                ]);
                $lockedRequest->update(['status' => 'pending_signatures']);
                return $agreement->refresh();
            });
        } catch (Throwable $exception) {
            if ($createdPath) Storage::disk('local')->delete($createdPath);
            throw $exception;
        }

        $this->activity->record($request, $actor, 'agreement_generated', 'Purchase agreement '.$agreement->agreement_reference.' version '.$agreement->version.' generated.', 'agreement_preparation', 'pending_signatures', $quote->businessProfile, $quote, ['agreement_id' => $agreement->id, 'version' => $agreement->version]);
        return $agreement;
    }

    /** @return list<string> */
    public function missingRequiredFields(PurchaseAgreement $agreement): array
    {
        $data = $agreement->agreement_data ?? [];
        $required = [
            'buyer.business_name' => data_get($data, 'buyer.business_name'),
            'buyer.registration_number' => data_get($data, 'buyer.registration_number'),
            'buyer.country' => data_get($data, 'buyer.country'),
            'seller.business_name' => data_get($data, 'seller.business_name'),
            'seller.registration_number' => data_get($data, 'seller.registration_number'),
            'seller.country' => data_get($data, 'seller.country'),
            'coffee.crop_type' => data_get($data, 'coffee.crop_type'),
            'commercial.quantity' => data_get($data, 'commercial.quantity'),
            'commercial.unit_price' => data_get($data, 'commercial.unit_price'),
            'commercial.currency' => data_get($data, 'commercial.currency'),
            'commercial.origin' => data_get($data, 'commercial.origin'),
            'commercial.destination' => data_get($data, 'commercial.destination'),
            'commercial.delivery_terms' => data_get($data, 'commercial.delivery_terms'),
            'commercial.incoterm' => data_get($data, 'commercial.incoterm'),
            'commercial.expected_delivery_date' => data_get($data, 'commercial.expected_delivery_date'),
            'commercial.payment_terms' => data_get($data, 'commercial.payment_terms'),
            'commercial.packaging' => data_get($data, 'commercial.packaging'),
            'commercial.quality_conditions' => data_get($data, 'commercial.quality_conditions'),
            'commercial.inspection_conditions' => data_get($data, 'commercial.inspection_conditions'),
            'terms.buyer_responsibilities' => data_get($data, 'terms.buyer_responsibilities'),
            'terms.seller_responsibilities' => data_get($data, 'terms.seller_responsibilities'),
            'terms.compliance_requirements' => data_get($data, 'terms.compliance_requirements'),
            'terms.governing_law' => data_get($data, 'terms.governing_law'),
            'terms.dispute_resolution' => data_get($data, 'terms.dispute_resolution'),
        ];

        return collect($required)->filter(fn ($value) => blank($value))->keys()->values()->all();
    }

    /** @param array<string, string|null> $terms */
    public function updateTerms(PurchaseAgreement $agreement, array $terms, User $actor): PurchaseAgreement
    {
        $path = null;
        try {
            [$updated, $oldPath] = DB::transaction(function () use ($agreement, $terms, $actor, &$path): array {
                $locked = PurchaseAgreement::query()->lockForUpdate()->findOrFail($agreement->id);
                if ($locked->signatures()->exists() || ! in_array($locked->status, ['draft', 'awaiting_buyer_signature'], true)) {
                    throw ValidationException::withMessages(['agreement' => 'Terms are locked after a party signs. Create a new agreement version to change signed terms.']);
                }

                $locked->loadMissing(['lotRequest.businessProfile', 'quote.businessProfile']);
                $existingData = $locked->agreement_data ?? [];
                $data = $this->snapshot($locked->lotRequest, $locked->quote);
                $data['agreement_date'] = $existingData['agreement_date'] ?? $data['agreement_date'];
                $data['terms'] = [...($existingData['terms'] ?? []), ...$terms];
                $html = $this->renderDocument($locked, [], $data);
                $path = 'purchase-agreements/'.$locked->lot_request_id.'/'.$locked->agreement_reference.'-v'.$locked->version.'-draft.html';
                if (! Storage::disk('local')->put($path, $html)) {
                    throw new \RuntimeException('The updated agreement document could not be stored.');
                }
                $oldPath = $locked->agreement_document_path;
                $locked->update(['agreement_data' => $data, 'agreement_document_path' => $path, 'agreement_hash' => hash('sha256', $html)]);
                return [$locked->refresh(), $oldPath];
            });
        } catch (Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($oldPath && $oldPath !== $path) Storage::disk('local')->delete($oldPath);

        $this->activity->record($updated->lotRequest, $actor, 'agreement_terms_updated', 'Agreement terms were completed before signature.', null, null, null, $updated->quote, ['agreement_id' => $updated->id]);
        return $updated;
    }

    /** @param array<string, mixed> $signature */
    public function sign(PurchaseAgreement $agreement, User $actor, BusinessProfile $business, string $partyRole, array $signature): PurchaseAgreement
    {
        $signedPath = null;
        try {
            $agreement = DB::transaction(function () use ($agreement, $actor, $business, $partyRole, $signature, &$signedPath): PurchaseAgreement {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with(['lotRequest', 'quote.businessProfile'])->findOrFail($agreement->id);
            if ($locked->status === 'fully_signed' || $locked->signatures()->where('party_role', $partyRole)->exists()) {
                throw ValidationException::withMessages(['signature' => 'This party has already signed this agreement version.']);
            }
            if (! in_array($locked->status, ['awaiting_buyer_signature', 'awaiting_seller_signature'], true)) {
                throw ValidationException::withMessages(['agreement' => 'This agreement is not open for signature.']);
            }
            $requiredParty = $locked->status === 'awaiting_buyer_signature' ? 'buyer' : 'seller';
            if ($partyRole !== $requiredParty) {
                throw ValidationException::withMessages(['agreement' => 'The other party must sign this agreement version first.']);
            }
            if ($locked->signatures()->where('signer_user_id', $actor->id)->exists()) {
                throw ValidationException::withMessages(['signature' => 'The same user cannot sign on behalf of both transaction parties.']);
            }
            $missing = $this->missingRequiredFields($locked);
            if ($missing !== []) {
                throw ValidationException::withMessages(['agreement' => 'Complete all missing agreement fields before signing: '.implode(', ', $missing)]);
            }
            if (! $locked->agreement_document_path || ! Storage::disk('local')->exists($locked->agreement_document_path)) {
                throw ValidationException::withMessages(['agreement' => 'The agreement document is unavailable.']);
            }
            $actualHash = hash_file('sha256', Storage::disk('local')->path($locked->agreement_document_path));
            if (! hash_equals((string) $locked->agreement_hash, $actualHash)) {
                throw ValidationException::withMessages(['agreement' => 'The agreement document integrity check failed.']);
            }
            if (($signature['consent_to_sign'] ?? false) !== true || trim((string) ($signature['signature_representation'] ?? '')) !== trim((string) ($signature['signer_name'] ?? ''))) {
                throw ValidationException::withMessages(['signature' => 'Enter your own name and explicitly consent to sign.']);
            }

            PurchaseAgreementSignature::query()->create([
                'purchase_agreement_id' => $locked->id,
                'business_profile_id' => $business->id,
                'signer_user_id' => $actor->id,
                'party_role' => $partyRole,
                'signer_name' => $signature['signer_name'],
                'signer_title' => $signature['signer_title'] ?? null,
                'signature_method' => 'typed_name',
                'signature_representation' => $signature['signature_representation'],
                'consent_to_sign' => true,
                'agreement_hash' => $locked->agreement_hash,
                'audit_metadata' => $signature['audit_metadata'] ?? [],
                'signed_at' => now(),
            ]);

            $signatureCount = $locked->signatures()->count();
            if ($signatureCount === 1) {
                $locked->update(['first_signed_at' => now(), 'status' => $partyRole === 'buyer' ? 'awaiting_seller_signature' : 'awaiting_buyer_signature']);
            } elseif ($signatureCount === 2) {
                $signatures = $locked->signatures()->with('businessProfile')->orderBy('signed_at')->get();
                $html = $this->renderDocument($locked, $signatures->all());
                $signedPath = 'purchase-agreements/'.$locked->lot_request_id.'/'.$locked->agreement_reference.'-v'.$locked->version.'-signed.html';
                if (! Storage::disk('local')->put($signedPath, $html)) {
                    throw new \RuntimeException('The signed agreement document could not be stored.');
                }
                $locked->update([
                    'signed_document_path' => $signedPath,
                    'signed_document_hash' => hash('sha256', $html),
                    'fully_signed_at' => now(),
                    'status' => 'pending_due_diligence',
                ]);
                $locked->lotRequest()->update(['status' => 'pending_due_diligence']);
                $review = PurchaseDueDiligenceReview::query()->firstOrCreate(
                    ['purchase_agreement_id' => $locked->id],
                    ['status' => 'not_started'],
                );
                $checklist = PurchaseDueDiligenceChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->get();
                foreach ($checklist as $item) {
                    PurchaseDueDiligenceReviewItem::query()->firstOrCreate(
                        ['purchase_due_diligence_review_id' => $review->id, 'checklist_name' => $item->name],
                        ['checklist_item_id' => $item->id, 'status' => 'pending'],
                    );
                }
            }

                return $locked->refresh();
            });
        } catch (Throwable $exception) {
            if ($signedPath) Storage::disk('local')->delete($signedPath);
            throw $exception;
        }

        $this->activity->record($agreement->lotRequest, $actor, $agreement->status === 'pending_due_diligence' ? 'agreement_fully_signed' : 'agreement_party_signed', ucfirst($partyRole).' party signed agreement version '.$agreement->version.'.', null, $agreement->status, $business, $agreement->quote, ['agreement_id' => $agreement->id, 'version' => $agreement->version]);
        return $agreement;
    }

    public function requestChanges(PurchaseAgreement $agreement, User $actor, string $message): PurchaseAgreement
    {
        $updated = DB::transaction(function () use ($agreement): PurchaseAgreement {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('quote')->findOrFail($agreement->id);
            if (! in_array($locked->status, ['awaiting_buyer_signature', 'awaiting_seller_signature'], true)) {
                throw ValidationException::withMessages(['agreement' => 'This agreement can no longer be amended.']);
            }
            $locked->update(['status' => 'superseded', 'superseded_at' => now()]);
            $locked->quote()->update(['status' => 'changes_requested']);
            $locked->lotRequest()->update(['status' => 'negotiating']);
            return $locked->refresh();
        });

        $this->activity->record($updated->lotRequest, $actor, 'agreement_changes_requested', $message, $agreement->status, 'superseded', $updated->quote?->businessProfile, $updated->quote, ['agreement_id' => $updated->id, 'version' => $updated->version]);
        return $updated;
    }

    /** @return array<string, mixed> */
    private function snapshot(LotRequest $request, LotRequestQuote $quote): array
    {
        $business = static fn (BusinessProfile $profile): array => $profile->only([
            'id', 'business_name', 'registration_number', 'tax_id', 'business_type', 'contact_email', 'contact_phone',
            'address_line_1', 'address_line_2', 'city', 'state', 'country', 'postal_code',
        ]);

        return [
            'agreement_date' => now()->toDateString(),
            'request_reference' => $request->request_number,
            'buyer' => $business($request->businessProfile),
            'seller' => $business($quote->businessProfile),
            'coffee' => [
                'crop_type' => $request->crop_type,
                'variety' => $request->variety,
                'grade' => $request->grade,
                'screen_size' => $request->screen_size,
                'quality_specifications' => $quote->quality_specifications ?: $request->quality_specifications,
                'processing_method' => $quote->processing_method ?: $request->processing_method,
            ],
            'commercial' => [
                'quantity' => (float) $quote->quantity,
                'unit' => $quote->unit,
                'unit_price' => (float) $quote->unit_price,
                'total_value' => (float) ($quote->total_value ?? ((float) $quote->quantity * (float) $quote->unit_price)),
                'currency' => $quote->currency,
                'origin' => $quote->origin ?: $request->origin,
                'destination' => $quote->destination ?: $request->destination,
                'delivery_terms' => $quote->delivery_terms,
                'incoterm' => $quote->incoterm ?: $request->incoterm,
                'expected_delivery_date' => $quote->expected_delivery_date?->toDateString() ?: $request->preferred_delivery_date?->toDateString(),
                'payment_terms' => $quote->payment_terms,
                'packaging' => $quote->packaging,
                'quality_conditions' => $quote->quality_conditions ?: $quote->quality_specifications ?: $request->quality_specifications,
                'inspection_conditions' => $quote->inspection_conditions,
                'additional_conditions' => $quote->additional_conditions,
            ],
            'terms' => [
                'buyer_responsibilities' => null,
                'seller_responsibilities' => null,
                'compliance_requirements' => null,
                'governing_law' => null,
                'dispute_resolution' => null,
            ],
        ];
    }

    /** @param iterable<PurchaseAgreementSignature> $signatures @param array<string, mixed>|null $data */
    private function renderDocument(PurchaseAgreement $agreement, iterable $signatures, ?array $data = null): string
    {
        return view('agreements.purchase-contract', [
            'agreement' => $data ?? $agreement->agreement_data,
            'reference' => $agreement->agreement_reference,
            'version' => $agreement->version,
            'signatures' => $signatures,
        ])->render();
    }

    private function newReference(): string
    {
        do { $reference = 'PA-'.now()->format('Y').'-'.Str::upper(Str::random(8)); }
        while (PurchaseAgreement::query()->where('agreement_reference', $reference)->exists());
        return $reference;
    }
}
