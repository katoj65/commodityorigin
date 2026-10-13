<?php

namespace App\Services;

use App\Models\LogisticsQuoteRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class LogisticsQuoteRequestService
{
    /**
     * Get a base query builder for logistics quote requests.
     */
    public function query(): Builder
    {
        return LogisticsQuoteRequest::query();
    }

    /**
     * Get every quote request a given user has made, newest first.
     *
     * @return Collection<int, LogisticsQuoteRequest>
     */
    public function forUser(User $user): Collection
    {
        return LogisticsQuoteRequest::query()
            ->where('user_id', $user->id)
            ->with(['originRegion', 'exportPort', 'destinationPort', 'quotedBy'])
            ->latest()
            ->get();
    }

    /**
     * Get every quote request still awaiting a quote, oldest first.
     *
     * @return Collection<int, LogisticsQuoteRequest>
     */
    public function pending(): Collection
    {
        return LogisticsQuoteRequest::query()
            ->where('status', 'pending')
            ->oldest()
            ->get();
    }

    /**
     * Submit a new freight quote request on behalf of a user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): LogisticsQuoteRequest
    {
        return LogisticsQuoteRequest::query()->create([
            ...$data,
            'user_id' => $user->id,
            'status' => 'pending',
            'reference' => $this->generateReference(),
        ]);
    }

    /**
     * Record a freight quote against a pending request.
     */
    public function submitQuote(LogisticsQuoteRequest $request, User $respondedBy, float $amount, string $currency = 'USD'): LogisticsQuoteRequest
    {
        $request->update([
            'status' => 'quoted',
            'quoted_amount' => $amount,
            'quoted_currency' => strtoupper($currency),
            'quoted_at' => now(),
            'quoted_by_user_id' => $respondedBy->id,
        ]);

        return $request->refresh();
    }

    /**
     * Mark a quoted request as accepted by the requester.
     */
    public function accept(LogisticsQuoteRequest $request): LogisticsQuoteRequest
    {
        $request->update(['status' => 'accepted']);

        return $request->refresh();
    }

    /**
     * Mark a quoted request as declined by the requester.
     */
    public function decline(LogisticsQuoteRequest $request): LogisticsQuoteRequest
    {
        $request->update(['status' => 'declined']);

        return $request->refresh();
    }

    /**
     * Build a unique, human-readable reference for a quote request,
     * e.g. "LQR-2026-A1B2C3".
     */
    protected function generateReference(): string
    {
        do {
            $candidate = sprintf('LQR-%s-%s', now()->format('Y'), strtoupper(Str::random(6)));
        } while (LogisticsQuoteRequest::query()->where('reference', $candidate)->exists());

        return $candidate;
    }
}
