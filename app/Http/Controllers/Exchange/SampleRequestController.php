<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Models\Market;
use App\Models\SampleRequest;
use App\Models\SampleRequestDocument;
use App\Services\MarketService;
use App\Services\SampleRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SampleRequestController extends Controller
{
    public function __construct(private readonly SampleRequestService $samples) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SampleRequest::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['pending', 'clarification_requested', 'accepted', 'rejected', 'preparing', 'dispatched', 'delivered', 'cancelled'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                if ($request->filled('date_from') && strtotime((string) $value) < strtotime((string) $request->input('date_from'))) {
                    $fail('The end date must be on or after the start date.');
                }
            }],
            'view' => ['nullable', Rule::in(['all', 'my_requests', 'received_requests', 'in_progress', 'completed', 'pending', 'approved', 'dispatched', 'delivered', 'closed', 'awaiting_action', 'in_fulfilment'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = (int) $request->user()->id;
        $base = SampleRequest::query()->where(fn ($query) => $query
            ->where('requester_user_id', $userId)
            ->orWhere('seller_user_id', $userId));
        $query = (clone $base)->with([
            'market:id,title,lot_id,metadata',
            'market.lot:id,lot_number',
            'lot:id,lot_number,grade,process',
            'requester:id,first_name,last_name,email',
            'seller:id,first_name,last_name,email',
        ]);

        if (! empty($filters['status'])) $query->where('status', $filters['status']);
        match ($filters['view'] ?? 'all') {
            'my_requests' => $query->where('requester_user_id', $userId),
            'received_requests' => $query->where('seller_user_id', $userId),
            'in_progress' => $query->whereIn('status', ['accepted', 'preparing', 'dispatched']),
            'completed' => $query->whereIn('status', ['delivered', 'rejected', 'cancelled']),
            'pending' => $query->where('status', 'pending'),
            'awaiting_action' => $query->whereIn('status', ['pending', 'clarification_requested']),
            'in_fulfilment' => $query->whereIn('status', ['accepted', 'preparing', 'dispatched']),
            'approved' => $query->where('status', 'accepted'),
            'dispatched' => $query->where('status', 'dispatched'),
            'delivered' => $query->where('status', 'delivered'),
            'closed' => $query->whereIn('status', ['delivered', 'rejected', 'cancelled']),
            default => null,
        };
        if (! empty($filters['date_from'])) $query->whereDate('created_at', '>=', $filters['date_from']);
        if (! empty($filters['date_to'])) $query->whereDate('created_at', '<=', $filters['date_to']);
        if (! empty($filters['search'])) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['search']).'%';
            $query->where(function ($search) use ($term): void {
                $search->where('reference', 'like', $term)
                    ->orWhereHas('market', fn ($market) => $market->where('title', 'like', $term)->orWhere('lot_code', 'like', $term))
                    ->orWhereHas('lot', fn ($lot) => $lot->where('lot_number', 'like', $term))
                    ->orWhereHas('requester', fn ($party) => $party->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term))
                    ->orWhereHas('seller', fn ($party) => $party->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term));
            });
        }

        $total = (clone $base)->count();
        $pending = (clone $base)->whereIn('status', ['pending', 'clarification_requested'])->count();
        $inFulfilment = (clone $base)->whereIn('status', ['accepted', 'preparing', 'dispatched'])->count();
        $dispatched = (clone $base)->where('status', 'dispatched')->count();
        $delivered = (clone $base)->where('status', 'delivered')->count();
        $tabCounts = [
            'all' => $total,
            'my_requests' => (clone $base)->where('requester_user_id', $userId)->count(),
            'received_requests' => (clone $base)->where('seller_user_id', $userId)->count(),
            'pending' => (clone $base)->where('status', 'pending')->count(),
            'in_progress' => $inFulfilment,
            'completed' => (clone $base)->whereIn('status', ['delivered', 'rejected', 'cancelled'])->count(),
        ];
        $requests = $query->latest()->paginate(12)->withQueryString();

        return Inertia::render('Exchange/SampleRequests/Index', [
            'requests' => $requests->through(fn (SampleRequest $sample): array => $this->summary($sample, $userId)),
            'filters' => $filters,
            'stats' => ['total' => $total, 'awaiting_action' => $pending, 'in_fulfilment' => $inFulfilment, 'dispatched' => $dispatched, 'delivered' => $delivered, 'tabs' => $tabCounts],
        ]);
    }

    public function store(Request $request, MarketService $markets): RedirectResponse
    {
        Gate::authorize('create', SampleRequest::class);
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'market_id' => ['required', 'integer', Rule::exists('markets', 'id')],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'mt', 'MT', 'bag', 'bags', 'BAG', 'BAGS'])],
            'purpose' => ['required', Rule::in(['quality_evaluation', 'laboratory_testing', 'roasting_trial', 'commercial_evaluation', 'other'])],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'recipient_name' => ['required', 'string', 'max:160'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['required', 'email', 'max:190'],
            'contact_phone' => ['required', 'string', 'max:60'],
            'destination_country' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:40'],
            'delivery_method' => ['nullable', 'string', 'max:100'],
            'delivery_instructions' => ['nullable', 'string', 'max:2000'],
            'sample_cost_preference' => ['required', Rule::in(['prefer_free', 'willing_to_pay'])],
            'buyer_covers_shipping' => ['required', 'boolean'],
            'commercial_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $market = $markets->inspectionListing((int) $data['market_id']);
        if (! $market) {
            return back()->withErrors(['market_id' => 'This listing is no longer available for sample requests.'])->withInput();
        }

        $sampleRequest = $this->samples->create($market, $request->user(), $data);
        return redirect()->route('sample-requests.show', $sampleRequest)->with('success', 'Sample request submitted. The seller has been notified.');
    }

    public function show(Request $request, SampleRequest $sampleRequest): Response
    {
        Gate::authorize('view', $sampleRequest);
        $sampleRequest->load([
            'market:id,title,lot_id,metadata', 'market.lot:id,lot_number', 'lot:id,lot_number,grade,process,origin',
            'requester:id,first_name,last_name,email,telephone', 'seller:id,first_name,last_name,email,telephone',
            'activities.actor:id,first_name,last_name', 'documents.uploader:id,first_name,last_name',
        ]);

        return Inertia::render('Exchange/SampleRequests/Show', [
            'sampleRequest' => [
                ...$this->summary($sampleRequest, (int) $request->user()->id),
                'purpose' => $sampleRequest->purpose,
                'requirements' => $sampleRequest->requirements,
                'recipient_name' => $sampleRequest->recipient_name,
                'organisation' => $sampleRequest->organisation,
                'contact_email' => $sampleRequest->contact_email,
                'contact_phone' => $sampleRequest->contact_phone,
                'destination_country' => $sampleRequest->destination_country,
                'city' => $sampleRequest->city,
                'delivery_address' => $sampleRequest->delivery_address,
                'postal_code' => $sampleRequest->postal_code,
                'delivery_method' => $sampleRequest->delivery_method,
                'delivery_instructions' => $sampleRequest->delivery_instructions,
                'sample_cost_preference' => $sampleRequest->sample_cost_preference,
                'buyer_covers_shipping' => $sampleRequest->buyer_covers_shipping,
                'commercial_notes' => $sampleRequest->commercial_notes,
                'seller_response' => $sampleRequest->seller_response,
                'preparation_notes' => $sampleRequest->preparation_notes,
                'prepared_at' => $sampleRequest->prepared_at?->toIso8601String(),
                'courier' => $sampleRequest->courier,
                'tracking_reference' => $sampleRequest->tracking_reference,
                'dispatched_at' => $sampleRequest->dispatched_at?->toIso8601String(),
                'expected_delivery_date' => $sampleRequest->expected_delivery_date?->toDateString(),
                'dispatch_notes' => $sampleRequest->dispatch_notes,
                'delivered_at' => $sampleRequest->delivered_at?->toIso8601String(),
                'requester' => $this->party($sampleRequest->requester),
                'seller' => $this->party($sampleRequest->seller),
                'lot' => ['reference' => $sampleRequest->lot?->lot_number, 'type' => $sampleRequest->market?->type, 'grade' => $sampleRequest->lot?->grade, 'process' => $sampleRequest->lot?->process, 'origin' => $sampleRequest->lot?->origin],
                'activities' => $sampleRequest->activities->map(fn ($activity): array => [
                    'id' => $activity->id, 'event_type' => $activity->event_type, 'message' => $activity->message,
                    'from_status' => $activity->from_status, 'to_status' => $activity->to_status,
                    'actor' => $activity->actor?->name ?? 'Account unavailable', 'created_at' => $activity->created_at?->toIso8601String(),
                ])->values(),
                'documents' => $sampleRequest->documents->map(fn ($document): array => [
                    'id' => $document->id, 'name' => $document->original_name, 'size' => $document->file_size,
                    'uploaded_by' => $document->uploader?->name ?? 'Account unavailable',
                    'created_at' => $document->created_at?->toIso8601String(),
                    'download_url' => route('sample-requests.documents.download', [$sampleRequest, $document]),
                ])->values(),
            ],
            'isRequester' => (int) $sampleRequest->requester_user_id === (int) $request->user()->id,
            'isSeller' => (int) $sampleRequest->seller_user_id === (int) $request->user()->id,
        ]);
    }

    public function sellerRespond(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('sellerRespond', $sampleRequest);
        $data = $request->validate([
            'action' => ['required', Rule::in(['accept', 'reject', 'clarify'])],
            'message' => [Rule::requiredIf(fn () => in_array($request->input('action'), ['reject', 'clarify'], true)), 'nullable', 'string', 'min:5', 'max:2000'],
        ]);
        $this->samples->sellerRespond($sampleRequest, $request->user(), $data['action'], $data['message'] ?? null);
        return back()->with('success', 'Your response has been recorded.');
    }

    public function provideClarification(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('buyerRespond', $sampleRequest);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->samples->provideClarification($sampleRequest, $request->user(), $data['message']);
        return back()->with('success', 'Clarification sent to the seller.');
    }

    public function prepare(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('sellerRespond', $sampleRequest);
        $data = $request->validate(['preparation_notes' => ['nullable', 'string', 'max:2000']]);
        $this->samples->prepare($sampleRequest, $request->user(), $data['preparation_notes'] ?? null);
        return back()->with('success', 'Sample preparation started.');
    }

    public function dispatch(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('sellerRespond', $sampleRequest);
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:160'],
            'tracking_reference' => ['required', 'string', 'max:160'],
            'dispatch_date' => ['required', 'date', 'before_or_equal:today'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:dispatch_date'],
            'dispatch_notes' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
        ]);
        $this->samples->dispatch($sampleRequest, $request->user(), $data);
        if ($request->hasFile('document')) {
            $this->uploadDocument($request, $sampleRequest, $data['document']);
        }
        return back()->with('success', 'Sample dispatch details saved.');
    }

    public function updateTracking(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('sellerRespond', $sampleRequest);
        $data = $request->validate([
            'courier' => ['sometimes', 'nullable', 'string', 'max:160'],
            'tracking_reference' => ['sometimes', 'nullable', 'string', 'max:160'],
            'expected_delivery_date' => ['sometimes', 'nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) use ($sampleRequest): void {
                if ($value && $sampleRequest->dispatched_at
                    && \Illuminate\Support\Carbon::parse($value)->startOfDay()->lt($sampleRequest->dispatched_at->copy()->startOfDay())) {
                    $fail('The expected delivery date must be on or after the dispatch date.');
                }
            }],
            'dispatch_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'document' => ['sometimes', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
        ]);
        $document = $data['document'] ?? null;
        unset($data['document']);
        if (! $data && ! $document) return back()->withErrors(['tracking_reference' => 'Provide tracking details or a supporting document to save.']);
        if ($data) $this->samples->updateTracking($sampleRequest, $request->user(), $data);
        if ($document) $this->uploadDocument($request, $sampleRequest, $document);
        return back()->with('success', 'Tracking details updated.');
    }

    public function confirmDelivery(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('buyerRespond', $sampleRequest);
        $this->samples->confirmDelivery($sampleRequest, $request->user());
        return back()->with('success', 'Sample receipt confirmed.');
    }

    public function cancel(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('buyerRespond', $sampleRequest);
        $this->samples->cancel($sampleRequest, $request->user());
        return back()->with('success', 'Sample request cancelled.');
    }

    public function upload(Request $request, SampleRequest $sampleRequest): RedirectResponse
    {
        Gate::authorize('sellerRespond', $sampleRequest);
        if (! in_array($sampleRequest->status, ['accepted', 'preparing', 'dispatched'], true)) {
            return back()->withErrors(['document' => 'Supporting documents can be added after the request is accepted.']);
        }
        $data = $request->validate(['document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240']]);
        $this->uploadDocument($request, $sampleRequest, $data['document']);
        return back()->with('success', 'Supporting document uploaded.');
    }

    public function download(Request $request, SampleRequest $sampleRequest, SampleRequestDocument $document): StreamedResponse
    {
        Gate::authorize('view', $sampleRequest);
        abort_unless((int) $document->sample_request_id === (int) $sampleRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);
        return Storage::disk('local')->download($document->storage_path, $document->original_name, ['Content-Type' => $document->mime_type ?: 'application/octet-stream']);
    }

    private function uploadDocument(Request $request, SampleRequest $sampleRequest, mixed $file): void
    {
        $path = $file->store('sample-requests/'.$sampleRequest->id, 'local');
        if (! is_string($path)) {
            throw new \RuntimeException('The supporting document could not be stored.');
        }
        $document = null;
        try {
            $document = $sampleRequest->documents()->create([
                'uploaded_by_user_id' => $request->user()->id,
                'storage_path' => $path,
                'original_name' => mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())) ?: 'sample-document', 0, 255),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
            app(SampleRequestService::class)->documentUploaded($sampleRequest, $request->user(), $document);
        } catch (\Throwable $exception) {
            $document?->delete();
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    private function summary(SampleRequest $sampleRequest, int $viewerId): array
    {
        $isRequester = (int) $sampleRequest->requester_user_id === $viewerId;
        $market = $sampleRequest->market;
        $lot = $sampleRequest->lot;
        return [
            'id' => $sampleRequest->id,
            'reference' => $sampleRequest->reference,
            'market_id' => $sampleRequest->market_id,
            'listing_reference' => $market?->lot_code ?: 'Listing #'.$sampleRequest->market_id,
            'coffee_name' => $market?->title ?: $lot?->lot_number ?: 'Coffee listing',
            'coffee_type' => $market?->type,
            'lot_reference' => $lot?->lot_number,
            'requester_name' => $sampleRequest->requester?->name ?? 'Buyer account',
            'seller_name' => $sampleRequest->seller?->name ?? 'Seller account',
            'counterparty_name' => $isRequester ? ($sampleRequest->seller?->name ?? 'Seller account') : ($sampleRequest->requester?->name ?? 'Buyer account'),
            'quantity' => (float) $sampleRequest->quantity,
            'unit' => $sampleRequest->unit,
            'purpose' => $sampleRequest->purpose,
            'status' => $sampleRequest->status,
            'destination' => collect([$sampleRequest->city, $sampleRequest->destination_country])->filter()->implode(', '),
            'seller_response' => $sampleRequest->seller_response,
            'created_at' => $sampleRequest->created_at?->toIso8601String(),
            'is_requester' => $isRequester,
        ];
    }

    private function party(?\App\Models\User $user): ?array
    {
        if (! $user) return null;
        return ['name' => $user->name, 'email' => $user->email, 'phone' => $user->telephone];
    }
}
