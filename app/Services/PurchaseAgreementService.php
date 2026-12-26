<?php

namespace App\Services;

use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\LotRequestQuoteVersion;
use App\Models\Order;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseAgreementSignature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseAgreementService
{
    public function __construct(
        private readonly LotRequestActivityService $activity,
        private readonly CoffeeExchangeTradeService $exchangeTrades,
    )
    {
    }

    public function createFromApprovedQuote(LotRequest $request, LotRequestQuote $quote, User $actor): PurchaseAgreement
    {
        $createdPath = null;
        try {
            $agreement = DB::transaction(function () use ($request, $quote, $actor, &$createdPath): PurchaseAgreement {
                $lockedRequest = LotRequest::query()->lockForUpdate()->with('user')->findOrFail($request->id);
                $lockedQuote = LotRequestQuote::query()->lockForUpdate()->with(['seller', 'submittedBy'])->findOrFail($quote->id);
                if ((int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                    || $lockedRequest->status !== 'agreement_preparation'
                    || $lockedQuote->status !== 'terms_agreed') {
                    throw ValidationException::withMessages(['agreement' => 'Both parties must agree to the quotation terms before an agreement is activated.']);
                }
                $requestCreatorId = $lockedRequest->user_id ?? $lockedRequest->created_by_user_id;
                $sellerId = $lockedQuote->seller_user_id ?? $lockedQuote->submitted_by_user_id ?? $lockedQuote->created_by_user_id;
                if ($requestCreatorId === null || $sellerId === null
                    || (int) $requestCreatorId === (int) $sellerId
                    || (int) $sellerId !== (int) $actor->id) {
                    throw ValidationException::withMessages(['agreement' => 'Only the responding user can activate an agreement after the buyer approves the quotation.']);
                }

                if ($lockedRequest->purchaseAgreements()->where('lot_request_quote_id', $lockedQuote->id)
                    ->whereNotIn('status', ['superseded', 'cancelled'])->exists()) {
                    throw ValidationException::withMessages(['agreement' => 'An active agreement already exists for this quotation.']);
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
                if ($quoteVersion->status !== 'terms_agreed') {
                    throw ValidationException::withMessages(['agreement' => 'The currently agreed quotation version is no longer active.']);
                }
                $data = $this->snapshot($lockedRequest, $lockedQuote);
                $agreement = PurchaseAgreement::query()->create([
                    'lot_request_id' => $lockedRequest->id,
                    'lot_request_quote_id' => $lockedQuote->id,
                    'lot_request_quote_version_id' => $quoteVersion->id,
                    'previous_agreement_id' => $previous?->id,
                    'agreement_reference' => $this->newReference(),
                    'version' => $version,
                    'status' => 'awaiting_buyer_signature',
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
                ]);
                $lockedRequest->update(['status' => 'pending_signatures']);
                return $agreement->refresh();
            });
        } catch (Throwable $exception) {
            if ($createdPath) Storage::disk('local')->delete($createdPath);
            throw $exception;
        }

        $this->activity->record($request, $actor, 'agreement_generated', 'Purchase agreement '.$agreement->agreement_reference.' version '.$agreement->version.' generated for the buyer and seller to sign.', 'agreement_preparation', 'pending_signatures', $quote, ['agreement_id' => $agreement->id, 'version' => $agreement->version]);
        return $agreement;
    }

    /** @return list<string> */
    public function missingRequiredFields(PurchaseAgreement $agreement): array
    {
        $data = $agreement->agreement_data ?? [];
        $agreement->loadMissing(['lotRequest.user', 'lotRequest.createdBy', 'quote.seller', 'quote.submittedBy']);
        $buyer = $agreement->lotRequest?->user ?? $agreement->lotRequest?->createdBy;
        $seller = $agreement->quote?->seller ?? $agreement->quote?->submittedBy;
        $required = [
            'buyer.name' => data_get($data, 'buyer.name') ?: $buyer?->name,
            'seller.name' => data_get($data, 'seller.name') ?: $seller?->name,
            'coffee.crop_type' => data_get($data, 'coffee.crop_type'),
            'commercial.quantity' => data_get($data, 'commercial.quantity'),
            'commercial.unit' => data_get($data, 'commercial.unit'),
            'commercial.unit_price' => data_get($data, 'commercial.unit_price'),
            'commercial.currency' => data_get($data, 'commercial.currency'),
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

                $locked->loadMissing(['lotRequest.user', 'lotRequest.createdBy', 'quote.seller', 'quote.submittedBy']);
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

        $this->activity->record($updated->lotRequest, $actor, 'agreement_terms_updated', 'Agreement terms were completed before signature.', null, null, $updated->quote, ['agreement_id' => $updated->id]);
        return $updated;
    }

    /** @param array<string, mixed> $signature */
    public function sign(PurchaseAgreement $agreement, User $actor, string $partyRole, array $signature): PurchaseAgreement
    {
        $signedPath = null;
        try {
            $agreement = DB::transaction(function () use ($agreement, $actor, $partyRole, $signature, &$signedPath): PurchaseAgreement {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with(['lotRequest', 'quote'])->findOrFail($agreement->id);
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
            $buyerId = (int) ($locked->lotRequest?->user_id ?? $locked->lotRequest?->created_by_user_id);
            $sellerId = (int) ($locked->quote?->seller_user_id ?? $locked->quote?->submitted_by_user_id ?? $locked->quote?->created_by_user_id);
            $expectedSignerId = $partyRole === 'buyer' ? $buyerId : $sellerId;
            if ($expectedSignerId !== (int) $actor->id || $buyerId === $sellerId) {
                throw ValidationException::withMessages(['signature' => 'Only the relevant buyer or seller account can sign this agreement.']);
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
                $signatures = $locked->signatures()->orderBy('signed_at')->get();
                $html = $this->renderDocument($locked, $signatures->all());
                $signedPath = 'purchase-agreements/'.$locked->lot_request_id.'/'.$locked->agreement_reference.'-v'.$locked->version.'-signed.html';
                if (! Storage::disk('local')->put($signedPath, $html)) {
                    throw new \RuntimeException('The signed agreement document could not be stored.');
                }
                $locked->update([
                    'signed_document_path' => $signedPath,
                    'signed_document_hash' => hash('sha256', $html),
                    'fully_signed_at' => now(),
                    'status' => 'fully_signed',
                ]);
                $locked->lotRequest()->update(['status' => 'fully_signed']);
                if ($locked->lotRequest?->market_id) {
                    $this->exchangeTrades->activateSignedAgreement($locked->refresh());
                }
            }

                return $locked->refresh();
            });
        } catch (Throwable $exception) {
            if ($signedPath) Storage::disk('local')->delete($signedPath);
            throw $exception;
        }

        $tradeOrderId = $agreement->status === 'fully_signed' && $agreement->lotRequest?->market_id
            ? Order::query()->where('purchase_agreement_id', $agreement->id)->value('id')
            : null;
        $this->activity->record(
            $agreement->lotRequest,
            $actor,
            $agreement->status === 'fully_signed' ? 'agreement_fully_signed' : 'agreement_party_signed',
            $actor->name.' signed as '.$partyRole.' on agreement version '.$agreement->version.'.',
            null,
            $agreement->status,
            $agreement->quote,
            ['agreement_id' => $agreement->id, 'version' => $agreement->version, 'order_id' => $tradeOrderId],
        );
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

        $this->activity->record($updated->lotRequest, $actor, 'agreement_changes_requested', $message, $agreement->status, 'superseded', $updated->quote, ['agreement_id' => $updated->id, 'version' => $updated->version]);
        return $updated;
    }

    /** @return array<string, mixed> */
    private function snapshot(LotRequest $request, LotRequestQuote $quote): array
    {
        $request->loadMissing(['user', 'createdBy', 'market.lot']);
        $quote->loadMissing(['seller', 'submittedBy']);
        $buyer = $request->user ?? $request->createdBy;
        $seller = $quote->seller ?? $quote->submittedBy;

        return [
            'agreement_date' => now()->toDateString(),
            'request_reference' => $request->request_number,
            'buyer' => ['user_id' => $buyer?->id, 'name' => $buyer?->name, 'email' => $buyer?->email],
            'seller' => ['user_id' => $seller?->id, 'name' => $seller?->name, 'email' => $seller?->email],
            'coffee' => [
                'listing_title' => $request->market?->title,
                'lot_reference' => $request->market?->lot?->lot_number,
                'crop_type' => $request->crop_type,
                'variety' => $request->variety,
                'grade' => $request->grade,
                'screen_size' => $request->screen_size,
                'quality_specifications' => $quote->quality_specifications ?: $request->quality_specifications,
                'processing_method' => $quote->processing_method ?: $request->processing_method,
            ],
            'commercial' => [
                'quantity' => (string) $quote->quantity,
                'unit' => $quote->unit,
                'unit_price' => (string) $quote->unit_price,
                'total_value' => (string) ($quote->total_value ?? number_format((float) $quote->quantity * (float) $quote->unit_price, 4, '.', '')),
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
