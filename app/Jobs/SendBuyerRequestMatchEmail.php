<?php

namespace App\Jobs;

use App\Mail\GenericMail;
use App\Models\BuyerRequestNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendBuyerRequestMatchEmail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [30, 120, 600, 1800];

    public int $uniqueFor = 86400;

    public function __construct(public readonly int $deliveryId)
    {
    }

    public function uniqueId(): string
    {
        return 'buyer-request-delivery-'.$this->deliveryId;
    }

    public function handle(): void
    {
        $claimed = DB::transaction(function (): bool {
            $delivery = BuyerRequestNotificationDelivery::query()->lockForUpdate()->findOrFail($this->deliveryId);

            if ($delivery->status === 'sent') {
                return false;
            }

            // Only one worker may own an active delivery. Stale claims can
            // be recovered after a worker has crashed or been terminated.
            if ($delivery->status === 'sending' && $delivery->updated_at?->gt(now()->subHour())) {
                return false;
            }

            $delivery->update([
                'status' => 'sending',
                'attempts' => $delivery->attempts + 1,
                'last_error' => null,
            ]);

            return true;
        });

        if (! $claimed) {
            return;
        }

        $delivery = BuyerRequestNotificationDelivery::query()
            ->with(['lotRequest', 'businessProfile'])
            ->findOrFail($this->deliveryId);

        $request = $delivery->lotRequest;
        $quantity = number_format((float) $request->quantity, 2).' '.strtoupper($request->unit);

        $details = [
            "A buyer request matches coffee currently available through {$delivery->businessProfile->business_name}.",
            '',
            "Request: {$request->request_number}",
            "Coffee type: {$request->crop_type}",
            "Quantity requested: {$quantity}",
        ];

        foreach ([
            'Grade' => $request->grade,
            'Variety' => $request->variety,
            'Screen size' => $request->screen_size,
            'Processing method' => $request->processing_method,
            'Origin preference' => $request->origin,
            'Destination' => $request->destination,
            'Preferred delivery date' => optional($request->preferred_delivery_date)->format('d M Y'),
            'Target price' => $request->target_price !== null
                ? number_format((float) $request->target_price, 4).' '.($request->currency ?? '')
                : null,
        ] as $label => $value) {
            if (filled($value)) {
                $details[] = "{$label}: {$value}";
            }
        }

        $details[] = '';
        $details[] = 'Sign in with an authorised seller account linked to this business to accept the request and submit a quotation.';

        try {
            Mail::to($delivery->recipient)->send(new GenericMail(
                "Coffee request {$request->request_number} matches your available inventory",
                implode("\n", $details),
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
        BuyerRequestNotificationDelivery::query()->whereKey($this->deliveryId)->update([
            'status' => 'failed',
            'last_error' => $exception ? mb_substr($exception->getMessage(), 0, 60000) : 'Email delivery failed.',
        ]);
    }
}
