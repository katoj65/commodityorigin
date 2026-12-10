<?php

namespace App\Services;

use App\Models\PurchaseAgreement;
use App\Models\PurchaseDueDiligenceChecklistItem;
use App\Models\PurchaseDueDiligenceReview;
use App\Models\PurchaseDueDiligenceReviewItem;
use App\Models\PurchaseTransactionAcknowledgement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseDueDiligenceService
{
    public function __construct(private readonly LotRequestActivityService $activity)
    {
    }

    public function start(PurchaseAgreement $agreement, User $administrator): PurchaseDueDiligenceReview
    {
        $review = DB::transaction(function () use ($agreement, $administrator): PurchaseDueDiligenceReview {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            if (! in_array($locked->status, ['pending_due_diligence', 'awaiting_information'], true)) {
                throw ValidationException::withMessages(['review' => 'Only a fully signed agreement can enter due diligence.']);
            }

            $review = PurchaseDueDiligenceReview::query()->firstOrCreate(
                ['purchase_agreement_id' => $locked->id],
                ['status' => 'not_started'],
            );
            $review->update([
                'status' => 'in_progress',
                'assigned_to_user_id' => $review->assigned_to_user_id ?: $administrator->id,
                'started_at' => $review->started_at ?: now(),
            ]);
            foreach (PurchaseDueDiligenceChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->get() as $checklist) {
                PurchaseDueDiligenceReviewItem::query()->firstOrCreate(
                    ['purchase_due_diligence_review_id' => $review->id, 'checklist_name' => $checklist->name],
                    ['checklist_item_id' => $checklist->id, 'status' => 'pending'],
                );
            }
            $locked->update(['status' => 'pending_due_diligence']);
            $locked->lotRequest()->update(['status' => 'pending_due_diligence']);
            return $review->refresh()->load('items');
        });
        $this->activity->record($agreement->lotRequest, $administrator, 'due_diligence_started', 'Administrative due diligence review started.', 'pending_due_diligence', 'pending_due_diligence', $agreement->quote?->businessProfile, $agreement->quote, ['agreement_id' => $agreement->id]);
        return $review;
    }

    public function updateItem(PurchaseDueDiligenceReview $review, PurchaseDueDiligenceReviewItem $item, User $administrator, string $status, ?string $notes): PurchaseDueDiligenceReviewItem
    {
        return DB::transaction(function () use ($review, $item, $administrator, $status, $notes): PurchaseDueDiligenceReviewItem {
            $lockedReview = PurchaseDueDiligenceReview::query()->lockForUpdate()->findOrFail($review->id);
            $lockedItem = PurchaseDueDiligenceReviewItem::query()->lockForUpdate()->findOrFail($item->id);
            abort_unless((int) $lockedItem->purchase_due_diligence_review_id === (int) $lockedReview->id, 404);
            if ($lockedReview->status !== 'in_progress' || ! in_array($status, ['pending', 'verified', 'failed', 'not_applicable'], true)) {
                throw ValidationException::withMessages(['status' => 'This checklist item cannot be updated in the current review state.']);
            }
            $lockedItem->update([
                'status' => $status,
                'notes' => $notes,
                'reviewed_by_user_id' => $administrator->id,
                'reviewed_at' => $status === 'pending' ? null : now(),
            ]);
            return $lockedItem->refresh();
        });
    }

    public function requestInformation(PurchaseAgreement $agreement, User $administrator, string $partyRole, string $message): PurchaseDueDiligenceReview
    {
        $review = DB::transaction(function () use ($agreement, $administrator, $partyRole, $message): PurchaseDueDiligenceReview {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            if ($locked->status !== 'pending_due_diligence' || ! in_array($partyRole, ['buyer', 'seller'], true)) {
                throw ValidationException::withMessages(['review' => 'Additional information can only be requested during due diligence.']);
            }
            $review = $locked->dueDiligenceReview()->lockForUpdate()->firstOrFail();
            $review->update(['status' => 'awaiting_information', 'request_message' => $message, 'requested_from_role' => $partyRole]);
            $locked->update(['status' => 'awaiting_information']);
            $locked->lotRequest()->update(['status' => 'awaiting_information']);
            return $review->refresh();
        });

        $this->activity->record($agreement->lotRequest, $administrator, 'due_diligence_information_requested', $message, 'pending_due_diligence', 'awaiting_information', $partyRole === 'seller' ? $agreement->quote?->businessProfile : null, $agreement->quote, ['agreement_id' => $agreement->id, 'party_role' => $partyRole]);
        return $review;
    }

    public function resume(PurchaseAgreement $agreement, User $administrator): PurchaseDueDiligenceReview
    {
        $review = DB::transaction(function () use ($agreement, $administrator): PurchaseDueDiligenceReview {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            $review = $locked->dueDiligenceReview()->lockForUpdate()->firstOrFail();
            if ($review->status !== 'awaiting_information') {
                throw ValidationException::withMessages(['review' => 'This review is not awaiting information.']);
            }
            $review->update(['status' => 'in_progress', 'request_message' => null, 'requested_from_role' => null, 'assigned_to_user_id' => $administrator->id]);
            $locked->update(['status' => 'pending_due_diligence']);
            $locked->lotRequest()->update(['status' => 'pending_due_diligence']);
            return $review->refresh();
        });
        $this->activity->record($agreement->lotRequest, $administrator, 'due_diligence_resumed', 'Due diligence resumed after requested information was received.', 'awaiting_information', 'pending_due_diligence', $agreement->quote?->businessProfile, $agreement->quote, ['agreement_id' => $agreement->id]);
        return $review;
    }

    public function approve(PurchaseAgreement $agreement, User $administrator, ?string $notes): PurchaseDueDiligenceReview
    {
        $review = DB::transaction(function () use ($agreement, $administrator, $notes): PurchaseDueDiligenceReview {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            $review = $locked->dueDiligenceReview()->with('items')->lockForUpdate()->firstOrFail();
            if ($review->status !== 'in_progress'
                || $review->items->isEmpty()
                || $review->items->contains(fn (PurchaseDueDiligenceReviewItem $item): bool => ! in_array($item->status, ['verified', 'not_applicable'], true))) {
                throw ValidationException::withMessages(['review' => 'Complete every checklist item as verified or not applicable before approval.']);
            }
            $review->update(['status' => 'approved', 'reviewed_by_user_id' => $administrator->id, 'review_notes' => $notes, 'completed_at' => now()]);
            $locked->update(['status' => 'due_diligence_approved']);
            $locked->lotRequest()->update(['status' => 'due_diligence_approved']);
            return $review->refresh();
        });

        $this->activity->record($agreement->lotRequest, $administrator, 'due_diligence_approved', $notes ?: 'Administrative due diligence approved.', 'pending_due_diligence', 'due_diligence_approved', null, $agreement->quote, ['agreement_id' => $agreement->id]);
        return $review;
    }

    public function reject(PurchaseAgreement $agreement, User $administrator, string $reason): PurchaseDueDiligenceReview
    {
        $review = DB::transaction(function () use ($agreement, $administrator, $reason): PurchaseDueDiligenceReview {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            $review = $locked->dueDiligenceReview()->lockForUpdate()->firstOrFail();
            if (! in_array($review->status, ['in_progress', 'awaiting_information'], true)) {
                throw ValidationException::withMessages(['review' => 'This due-diligence review cannot be rejected in its current state.']);
            }
            $review->update(['status' => 'rejected', 'reviewed_by_user_id' => $administrator->id, 'rejection_reason' => $reason, 'completed_at' => now()]);
            $locked->update(['status' => 'rejected']);
            $locked->lotRequest()->update(['status' => 'rejected']);
            return $review->refresh();
        });

        $this->activity->record($agreement->lotRequest, $administrator, 'due_diligence_rejected', $reason, 'pending_due_diligence', 'rejected', null, $agreement->quote, ['agreement_id' => $agreement->id]);
        return $review;
    }

    public function acknowledge(PurchaseAgreement $agreement, User $administrator, ?string $notes): PurchaseTransactionAcknowledgement
    {
        $acknowledgement = DB::transaction(function () use ($agreement, $administrator, $notes): PurchaseTransactionAcknowledgement {
            $locked = PurchaseAgreement::query()->lockForUpdate()->with('lotRequest')->findOrFail($agreement->id);
            $review = $locked->dueDiligenceReview()->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'due_diligence_approved' || $review->status !== 'approved') {
                throw ValidationException::withMessages(['acknowledgement' => 'A transaction can only be acknowledged after approved due diligence.']);
            }
            $ack = PurchaseTransactionAcknowledgement::query()->firstOrCreate(
                ['purchase_agreement_id' => $locked->id],
                [
                    'lot_request_id' => $locked->lot_request_id,
                    'transaction_reference' => $this->newTransactionReference(),
                    'administrator_user_id' => $administrator->id,
                    'due_diligence_outcome' => 'approved',
                    'review_notes' => $notes,
                    'acknowledged_at' => now(),
                ],
            );
            $locked->update(['status' => 'acknowledged']);
            $locked->lotRequest()->update(['status' => 'acknowledged']);
            return $ack;
        });

        $this->activity->record($agreement->lotRequest, $administrator, 'transaction_acknowledged', $notes ?: 'Transaction formally acknowledged after due diligence.', 'due_diligence_approved', 'acknowledged', null, $agreement->quote, ['agreement_id' => $agreement->id, 'transaction_reference' => $acknowledgement->transaction_reference]);
        return $acknowledgement;
    }

    public function createChecklistItem(array $data): PurchaseDueDiligenceChecklistItem
    {
        return PurchaseDueDiligenceChecklistItem::query()->create([
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => PurchaseDueDiligenceChecklistItem::query()->max('sort_order') + 1,
            'is_active' => true,
        ]);
    }

    private function newTransactionReference(): string
    {
        do { $reference = 'TXN-'.now()->format('Y').'-'.Str::upper(Str::random(8)); }
        while (PurchaseTransactionAcknowledgement::query()->where('transaction_reference', $reference)->exists());
        return $reference;
    }
}
