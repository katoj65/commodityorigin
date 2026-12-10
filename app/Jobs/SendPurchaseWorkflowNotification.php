<?php

namespace App\Jobs;

use App\Mail\GenericMail;
use App\Models\LotRequestEventDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendPurchaseWorkflowNotification implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [30, 120, 600, 1800];
    public int $uniqueFor = 86400;

    public function __construct(public readonly int $deliveryId) {}

    public function uniqueId(): string { return 'purchase-workflow-delivery-'.$this->deliveryId; }

    public function handle(): void
    {
        $claimed = DB::transaction(function (): bool {
            $delivery = LotRequestEventDelivery::query()->lockForUpdate()->findOrFail($this->deliveryId);
            if ($delivery->status === 'sent') return false;
            if ($delivery->status === 'sending' && $delivery->updated_at?->gt(now()->subHour())) return false;

            $delivery->update(['status' => 'sending', 'attempts' => $delivery->attempts + 1, 'last_error' => null]);
            return true;
        });

        if (! $claimed) return;

        $delivery = LotRequestEventDelivery::query()->with('activity.lotRequest')->findOrFail($this->deliveryId);
        $activity = $delivery->activity;
        $request = $activity->lotRequest;
        $subject = 'Purchase request '.$request->request_number.': '.str_replace('_', ' ', $activity->event_type);
        $lines = [
            'Purchase request: '.$request->request_number,
            'Update: '.str_replace('_', ' ', $activity->event_type),
        ];
        if ($activity->message) $lines[] = 'Details: '.$activity->message;
        if ($activity->to_status) $lines[] = 'Current status: '.$activity->to_status;

        try {
            Mail::to($delivery->recipient)->send(new GenericMail(
                $subject,
                implode("\n", $lines),
                'View purchase request',
                route('buyer-requests.show', $request),
            ));
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            $delivery->update(['status' => 'queued', 'last_error' => mb_substr($exception->getMessage(), 0, 60000)]);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        LotRequestEventDelivery::query()->whereKey($this->deliveryId)->update([
            'status' => 'failed',
            'last_error' => $exception ? mb_substr($exception->getMessage(), 0, 60000) : 'Email delivery failed.',
        ]);
    }
}
