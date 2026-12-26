<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfferProposalResource;
use App\Models\Offer;
use App\Services\OfferProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfferProposalController extends Controller
{
    public function __construct(private readonly OfferProposalService $proposals)
    {
    }

    public function store(Request $request, Offer $offer): JsonResponse
    {
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'conversation_id' => ['required', 'integer', Rule::exists('negotiation_conversations', 'id')],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', 'string', 'max:12'],
            'proposed_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'destination' => ['required', 'string', 'max:160'],
            'preferred_delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $result = $this->proposals->submit($offer, $request->user(), $data);
        $proposal = $result['proposal'];

        return response()->json([
            'message' => $result['created'] ? 'Proposal submitted to the offer seller.' : 'This proposal was already submitted.',
            'proposal' => (new OfferProposalResource($proposal))->resolve($request),
        ], $result['created'] ? 201 : 200);
    }
}
