<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\Market;
use App\Models\Notification;
use App\Models\SampleRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SampleRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_buyer_submission_is_listing_specific_idempotent_and_does_not_reserve_commercial_stock(): void
    {
        $buyer = User::factory()->create();
        [$seller, $lot, $listing] = $this->listing();
        $token = (string) Str::uuid();

        $payload = $this->submission($listing, $token);
        $this->actingAs($buyer)->post(route('sample-requests.store'), $payload)
            ->assertRedirect(route('sample-requests.show', SampleRequest::query()->firstOrFail()));
        $sample = SampleRequest::query()->firstOrFail();
        $this->actingAs($buyer)->post(route('sample-requests.store'), $payload)
            ->assertRedirect(route('sample-requests.show', $sample));

        $this->assertSame(1, SampleRequest::query()->count());
        $this->assertSame((int) $listing->id, (int) $sample->market_id);
        $this->assertSame((int) $lot->id, (int) $sample->lot_id);
        $this->assertSame((int) $seller->id, (int) $sample->seller_user_id);
        $this->assertSame((int) $buyer->id, (int) $sample->requester_user_id);
        $this->assertSame('pending', $sample->status);
        $this->assertSame('20.00', $listing->fresh()->available_quantity);
        $this->assertSame('0.00', $listing->fresh()->reserved_quantity);
        $this->assertDatabaseHas('sample_request_activities', ['sample_request_id' => $sample->id, 'event_type' => 'request_submitted']);
        $this->assertSame(1, Notification::query()->where('user_id', $seller->id)->where('category', 'sample_request')->count());
    }

    public function test_only_the_buyer_and_listing_seller_can_view_request_and_delivery_details(): void
    {
        $buyer = User::factory()->create();
        [$seller, , $listing] = $this->listing();
        $outsider = User::factory()->create();
        $sample = $this->createSample($buyer, $seller, $listing);

        $this->actingAs($buyer)->get(route('sample-requests.show', $sample))->assertOk();
        $this->actingAs($seller)->get(route('sample-requests.show', $sample))->assertOk();
        $this->actingAs($outsider)->get(route('sample-requests.show', $sample))->assertForbidden();
        $this->actingAs($outsider)->post(route('sample-requests.cancel', $sample))->assertForbidden();
    }

    public function test_complete_accept_prepare_dispatch_tracking_and_buyer_receipt_flow_is_historic_and_notifies_other_party(): void
    {
        $buyer = User::factory()->create();
        [$seller, , $listing] = $this->listing();
        $sample = $this->createSample($buyer, $seller, $listing);

        $this->actingAs($seller)->post(route('sample-requests.seller-response', $sample), ['action' => 'accept'])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $sample->fresh()->status);
        $this->actingAs($seller)->post(route('sample-requests.prepare', $sample), ['preparation_notes' => 'Sample packed for dispatch.'])->assertSessionHasNoErrors();
        $this->assertSame('preparing', $sample->fresh()->status);
        $this->actingAs($seller)->post(route('sample-requests.dispatch', $sample), [
            'courier' => 'DHL', 'tracking_reference' => 'TRACK-123', 'dispatch_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(4)->toDateString(), 'dispatch_notes' => 'Fragile sample package.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('dispatched', $sample->fresh()->status);
        $expectedDelivery = $sample->fresh()->expected_delivery_date->toDateString();
        $this->actingAs($seller)->patch(route('sample-requests.tracking', $sample), [
            'expected_delivery_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('expected_delivery_date');
        $this->assertSame($expectedDelivery, $sample->fresh()->expected_delivery_date->toDateString());
        $this->actingAs($seller)->patch(route('sample-requests.tracking', $sample), ['tracking_reference' => 'TRACK-456'])->assertSessionHasNoErrors();
        $this->assertSame('TRACK-456', $sample->fresh()->tracking_reference);
        $this->actingAs($buyer)->post(route('sample-requests.delivery.confirm', $sample))->assertSessionHasNoErrors();
        $sample->refresh();

        $this->assertSame('delivered', $sample->status);
        $this->assertSame((int) $buyer->id, (int) $sample->delivered_by_user_id);
        $this->assertNotNull($sample->delivered_at);
        $this->assertSame(5, $sample->activities()->count());
        $this->assertSame(4, Notification::query()->where('user_id', $buyer->id)->where('category', 'sample_request')->count());
        $this->assertSame(1, Notification::query()->where('user_id', $seller->id)->where('category', 'sample_request')->count());
        $this->assertSame('20.00', $listing->fresh()->available_quantity);
        $this->assertSame('0.00', $listing->fresh()->reserved_quantity);
    }

    public function test_clarification_rejection_and_cancellation_are_controlled_transitions(): void
    {
        $buyer = User::factory()->create();
        [$seller, , $listing] = $this->listing();
        $sample = $this->createSample($buyer, $seller, $listing);
        $this->actingAs($seller)->post(route('sample-requests.seller-response', $sample), ['action' => 'clarify', 'message' => 'Please confirm the preferred sample roast.'])->assertSessionHasNoErrors();
        $this->assertSame('clarification_requested', $sample->fresh()->status);
        $this->actingAs($buyer)->post(route('sample-requests.clarification', $sample), ['message' => 'Please send the sample green and unroasted.'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $sample->fresh()->status);
        $this->actingAs($buyer)->post(route('sample-requests.cancel', $sample))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $sample->fresh()->status);
        $this->actingAs($seller)->post(route('sample-requests.seller-response', $sample), ['action' => 'accept'])->assertSessionHasErrors('status');
        $this->assertSame(3, $sample->activities()->count());

        $second = $this->createSample($buyer, $seller, $listing, (string) Str::uuid());
        $this->actingAs($seller)->post(route('sample-requests.seller-response', $second), ['action' => 'reject', 'message' => 'Sample stock is not currently available.'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $second->fresh()->status);
        $this->assertSame('Sample stock is not currently available.', $second->fresh()->seller_response);
        $this->actingAs($seller)->post(route('sample-requests.prepare', $second), [])->assertSessionHasErrors('status');
    }

    public function test_unlinked_or_unavailable_listing_cannot_be_used_and_documents_are_private(): void
    {
        Storage::fake('local');
        $buyer = User::factory()->create();
        [$seller, , $listing] = $this->listing();
        $unlinked = Market::query()->create([
            'user_id' => $seller->id, 'lot_code' => 'UNLINKED-SAMPLE', 'title' => 'Legacy coffee',
            'quantity' => 10, 'available_quantity' => 10, 'reserved_quantity' => 0, 'unit' => 'kg', 'currency' => 'USD',
            'price_per_unit' => 4, 'status' => 'live', 'is_public' => true, 'metadata' => ['type' => 'Arabica'],
        ]);
        $this->actingAs($buyer)->post(route('sample-requests.store'), $this->submission($unlinked))->assertSessionHasErrors('market_id');
        $listing->update(['available_quantity' => 0]);
        $this->actingAs($buyer)->post(route('sample-requests.store'), $this->submission($listing))->assertSessionHasErrors('market_id');

        $listing->update(['available_quantity' => 20]);
        $sample = $this->createSample($buyer, $seller, $listing, (string) Str::uuid(), 'accepted');
        $file = UploadedFile::fake()->create('packing-note.pdf', 20, 'application/pdf');
        $this->actingAs($seller)->post(route('sample-requests.documents.store', $sample), ['document' => $file])->assertSessionHasNoErrors();
        $document = $sample->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);
        $this->actingAs($buyer)->get(route('sample-requests.documents.download', [$sample, $document]))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('sample-requests.documents.download', [$sample, $document]))->assertForbidden();
    }

    public function test_sample_requests_index_is_limited_to_listing_parties(): void
    {
        $buyer = User::factory()->create();
        [$seller, , $listing] = $this->listing();
        [$otherSeller, , $otherListing] = $this->listing();
        $first = $this->createSample($buyer, $seller, $listing);
        $second = $this->createSample(User::factory()->create(), $otherSeller, $otherListing);

        $this->actingAs($buyer)->get(route('sample-requests.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Exchange/SampleRequests/Index')->has('requests.data', 1)->where('requests.data.0.id', $first->id));
        $this->actingAs($seller)->get(route('sample-requests.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('requests.data', 1)->where('requests.data.0.id', $first->id));
        $this->actingAs($otherSeller)->get(route('sample-requests.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('requests.data', 1)->where('requests.data.0.id', $second->id));
        $this->actingAs($buyer)->get(route('sample-requests.index', ['view' => 'awaiting_action']))->assertOk()->assertInertia(fn ($page) => $page
            ->has('requests.data', 1)->where('requests.data.0.id', $first->id)->where('stats.total', 1));
        $this->actingAs($buyer)->get(route('sample-requests.index', ['view' => 'in_fulfilment']))->assertOk()->assertInertia(fn ($page) => $page
            ->has('requests.data', 0)->where('stats.awaiting_action', 1));
    }

    private function listing(): array
    {
        $seller = User::factory()->create();
        $lot = \App\Models\Lot::query()->create([
            'user_id' => $seller->id, 'lot_number' => 'LOT-'.strtoupper(Str::random(8)), 'process' => 'Washed', 'grade' => 'AA',
            'quantity_bags' => 50, 'bag_weight_kg' => 60, 'net_weight_kg' => 3000, 'status' => 'ready', 'origin' => 'Uganda',
        ]);
        $listing = Market::query()->create([
            'lot_id' => $lot->id, 'user_id' => $seller->id, 'lot_code' => 'LIST-'.strtoupper(Str::random(8)), 'title' => 'Uganda AA Washed',
            'quantity' => 20, 'available_quantity' => 20, 'reserved_quantity' => 0, 'unit' => 'kg', 'currency' => 'USD',
            'price_per_unit' => 4.8, 'status' => 'live', 'is_public' => true, 'metadata' => ['type' => 'Arabica'],
        ]);
        return [$seller, $lot, $listing];
    }

    private function submission(Market $listing, ?string $token = null): array
    {
        return [
            'submission_token' => $token ?: (string) Str::uuid(), 'market_id' => $listing->id, 'quantity' => 2, 'unit' => 'kg',
            'purpose' => 'quality_evaluation', 'recipient_name' => 'Buyer Test', 'contact_email' => 'buyer@example.test',
            'contact_phone' => '+256700000000', 'destination_country' => 'Uganda', 'city' => 'Kampala', 'delivery_address' => 'Plot 1, Kampala Road',
            'sample_cost_preference' => 'prefer_free', 'buyer_covers_shipping' => false,
        ];
    }

    private function createSample(User $buyer, User $seller, Market $listing, ?string $token = null, string $status = 'pending'): SampleRequest
    {
        return SampleRequest::query()->create([
            ...$this->submission($listing, $token), 'reference' => 'SR-'.strtoupper(Str::random(20)), 'lot_id' => $listing->lot_id,
            'requester_user_id' => $buyer->id, 'seller_user_id' => $seller->id, 'status' => $status,
        ]);
    }
}
