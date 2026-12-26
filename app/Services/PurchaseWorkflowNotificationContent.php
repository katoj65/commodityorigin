<?php

namespace App\Services;

use App\Models\LotRequestActivity;
use App\Models\PurchaseAgreement;

class PurchaseWorkflowNotificationContent
{
    /** @return array{title: string, body: string, action_url: string, data: array<string, mixed>, priority: string} */
    public function forActivity(LotRequestActivity $activity): array
    {
        $activity->loadMissing(['actor', 'lotRequest.user', 'lotRequest.createdBy', 'quote.seller', 'quote.submittedBy', 'quote.createdBy']);
        $request = $activity->lotRequest;
        $quote = $activity->quote;
        $buyer = $request->user ?? $request->createdBy;
        $seller = $quote?->seller ?? $quote?->submittedBy ?? $quote?->createdBy;
        $actor = $activity->actor;
        $requestReference = $request->request_number ?: 'Request #'.$request->id;
        $quoteReference = $quote ? 'Quotation #'.$quote->id : null;
        $eventAt = ($activity->created_at ?? now())->copy()->timezone(config('app.timezone'));
        $when = $eventAt->format('j F Y \\a\\t g:i A');
        $actorName = $actor?->name ?: 'A transaction participant';
        $quoteLabel = $quoteReference ? " ({$quoteReference})" : '';
        $agreementId = (int) data_get($activity->event_data, 'agreement_id', 0);
        $agreement = $agreementId > 0 ? PurchaseAgreement::query()->find($agreementId) : null;
        $agreementReference = $agreement?->agreement_reference ?: ($agreementId > 0 ? 'Agreement #'.$agreementId : null);

        [$title, $body, $priority] = match ($activity->event_type) {
            'request_published' => ['New purchase request', "{$actorName} published purchase request {$requestReference} for ".number_format((float) $request->quantity, 2, '.', ',').' '.($request->unit ?: 'kg').' of '.$request->crop_type." on {$when}.", 'normal'],
            'quotation_submitted' => ['New quotation received', "{$actorName} submitted a quotation{$quoteLabel} for purchase request {$requestReference} on {$when}.", 'high'],
            'quotation_withdrawn' => ['Quotation withdrawn', "{$actorName} withdrew their quotation{$quoteLabel} for purchase request {$requestReference} on {$when}.", 'normal'],
            'quotation_revised' => ['Quotation revised', "{$actorName} revised quotation{$quoteLabel} for purchase request {$requestReference} on {$when}.", 'high'],
            'quotation_changes_requested' => ['Quotation changes requested', "{$actorName} requested changes to your quotation{$quoteLabel} for purchase request {$requestReference} on {$when}.".$this->messageSuffix($activity), 'high'],
            'quotation_approved' => ['Quotation accepted', "Your quotation{$quoteLabel} for purchase request {$requestReference} was accepted by {$actorName} on {$when}.", 'high'],
            'quotation_rejected' => ['Quotation declined', "Your quotation{$quoteLabel} for purchase request {$requestReference} was declined by {$actorName} on {$when}.".$this->messageSuffix($activity), 'normal'],
            'quotation_terms_agreed' => ['Quotation terms confirmed', "{$actorName} confirmed the agreed terms for quotation{$quoteLabel} on purchase request {$requestReference} on {$when}.", 'high'],
            'agreement_generated' => ['Purchase agreement ready', "{$actorName} prepared purchase agreement ".($agreementReference ?: '')." for request {$requestReference} on {$when}. Review the agreement and sign when ready.", 'high'],
            'agreement_party_signed' => ['Agreement signed', "{$actorName} signed agreement ".($agreementReference ?: '')." for purchase request {$requestReference} on {$when}. Your signature is still required.", 'high'],
            'agreement_fully_signed' => ['Agreement fully signed', "Both parties signed agreement ".($agreementReference ?: '')." for purchase request {$requestReference} on {$when}.", 'high'],
            'agreement_terms_updated' => ['Agreement terms updated', "{$actorName} updated the draft terms of agreement ".($agreementReference ?: '')." for purchase request {$requestReference} on {$when}.", 'normal'],
            'agreement_changes_requested' => ['Agreement changes requested', "{$actorName} requested changes to agreement ".($agreementReference ?: '')." for purchase request {$requestReference} on {$when}.".$this->messageSuffix($activity), 'high'],
            'request_closed' => ['Purchase request closed', "{$actorName} closed purchase request {$requestReference} on {$when}. No further quotations can be submitted.", 'normal'],
            'request_cancelled' => ['Purchase request cancelled', "{$actorName} cancelled purchase request {$requestReference} on {$when}.", 'high'],
            default => [$this->fallbackTitle($activity->event_type), $this->fallbackBody($activity, $actorName, $requestReference, $when), 'normal'],
        };

        $data = [
            'activity_id' => $activity->id,
            'event_type' => $activity->event_type,
            'event_at' => $eventAt->toIso8601String(),
            'actor_user_id' => $actor?->id,
            'actor_name' => $actorName,
            'request_id' => $request->id,
            'request_reference' => $requestReference,
            'buyer_user_id' => $buyer?->id,
            'seller_user_id' => $seller?->id,
            'quote_id' => $quote?->id,
            'quote_reference' => $quoteReference,
            'agreement_id' => $agreement?->id,
            'agreement_reference' => $agreementReference,
        ];

        $actionUrl = route('buyer-requests.show', $request);
        if ($agreementId > 0) {
            $actionUrl .= '#purchase-agreement';
        } elseif ($quote) {
            $actionUrl .= '#seller-quotations';
        }

        return [
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'data' => $data,
            'priority' => $priority,
        ];
    }

    private function messageSuffix(LotRequestActivity $activity): string
    {
        return filled($activity->message) ? ' Message: '.$activity->message : '';
    }

    private function fallbackTitle(string $eventType): string
    {
        return str($eventType)->replace('_', ' ')->headline();
    }

    private function fallbackBody(LotRequestActivity $activity, string $actorName, string $requestReference, string $when): string
    {
        return ($activity->message ?: "{$actorName} updated purchase request {$requestReference}.")." Recorded on {$when}.";
    }
}
