<?php

namespace App\Jobs;

use App\Mail\GenericMail;
use App\Models\LotRequestEventDelivery;
use App\Services\PurchaseWorkflowNotificationContent;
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

    public function handle(PurchaseWorkflowNotificationContent $content): void
    {
        $claimed = DB::transaction(function (): bool {
            $delivery = LotRequestEventDelivery::query()->lockForUpdate()->findOrFail($this->deliveryId);
            if ($delivery->channel !== 'email' || $delivery->status === 'sent') return false;
            if ($delivery->status === 'sending' && $delivery->updated_at?->gt(now()->subHour())) return false;

            $delivery->update(['status' => 'sending', 'attempts' => $delivery->attempts + 1, 'last_error' => null]);
            return true;
        });

        if (! $claimed) return;

        try {
            $delivery = LotRequestEventDelivery::query()->with(['activity.lotRequest', 'activity.quote'])->findOrFail($this->deliveryId);
            $activity = $delivery->activity;
            $copy = $content->forActivity($activity);

            Mail::to($delivery->recipient)->send(new GenericMail(
                $copy['title'],
                $copy['body'],
                'View purchase request',
                $copy['action_url'],
            ));
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            LotRequestEventDelivery::query()->whereKey($this->deliveryId)->where('status', 'sending')->update([
                'status' => 'queued',
                'last_error' => mb_substr($exception->getMessage(), 0, 60000),
            ]);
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
