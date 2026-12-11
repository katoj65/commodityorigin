<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Jobs\SendPurchaseWorkflowNotification;
use App\Models\CoffeeGrade;
use App\Models\BusinessProfile;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\Inventory;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\PurchaseAgreement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BuyerRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
        CropVarietyMetadata::query()->create(['slug' => 'arabica', 'name' => 'Arabica', 'is_active' => true]);
        CropVarietyMetadata::query()->create(['slug' => 'robusta', 'name' => 'Robusta', 'is_active' => true]);
        CoffeeGrade::query()->create(['slug' => 'aa', 'name' => 'AA', 'is_active' => true]);
        Currency::query()->create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_active' => true]);
    }

    public function test_guest_cannot_access_purchase_requests(): void
    {
        $this->get(route('buyer-requests.index'))->assertRedirect(route('login'));
        $this->post(route('buyer-requests.store'), [])->assertRedirect(route('login'));
    }

    public function test_any_authenticated_user_can_create_a_request_without_a_business_record(): void
    {
        Queue::fake();
        $buyer = User::factory()->create(['role' => 'farmer']);
        $usersBefore = User::query()->count();

        $this->actingAs($buyer)->post(route('buyer-requests.store'), $this->requestPayload())
            ->assertSessionHasNoErrors();

        $request = LotRequest::query()->firstOrFail();
        $this->assertSame((int) $buyer->id, (int) $request->user_id);
        $this->assertSame((int) $buyer->id, (int) $request->created_by_user_id);
        $this->assertNull($request->business_profile_id);
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame('published', $request->status);
    }

    public function test_active_inventory_without_business_or_stock_can_submit_and_buyer_is_notified(): void
    {
        Queue::fake();
        $buyer = User::factory()->create(['role' => 'farmer']);
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $seller = User::factory()->create(['role' => 'farmer']);
        $this->activateInventory($seller);

        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())
            ->assertSessionHasNoErrors();

        $quote = LotRequestQuote::query()->firstOrFail();
        $this->assertNull($quote->business_profile_id);
        $this->assertSame((int) $seller->id, (int) $quote->seller_user_id);
        $this->assertSame((int) $seller->id, (int) $quote->submitted_by_user_id);
        $this->assertDatabaseCount('markets', 0);
        $this->assertDatabaseHas('lot_request_participations', [
            'lot_request_id' => $request->id,
            'seller_user_id' => $seller->id,
            'business_profile_id' => null,
            'status' => 'quoted',
        ]);

        $activity = $request->activity()->where('event_type', 'quotation_submitted')->firstOrFail();
        $delivery = $activity->deliveries()->where('user_id', $buyer->id)->firstOrFail();
        Queue::assertPushed(SendPurchaseWorkflowNotification::class, fn (SendPurchaseWorkflowNotification $job): bool => $job->deliveryId === $delivery->id);
        $this->assertDatabaseMissing('lot_request_event_deliveries', [
            'lot_request_activity_id' => $activity->id,
            'user_id' => $seller->id,
        ]);
    }

    public function test_active_inventory_is_the_only_submission_eligibility_and_self_quotes_are_denied(): void
    {
        $buyer = User::factory()->create(['role' => 'admin']);
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $inactive = User::factory()->create(['role' => 'processor']);
        $active = User::factory()->create(['role' => 'processor']);
        $this->activateInventory($active);

        $this->actingAs($inactive)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertForbidden();
        $this->actingAs($buyer)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertForbidden();
        $this->actingAs($active)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lot_request_quotes', 1);
    }

    public function test_buyer_sees_all_quotes_but_sellers_and_unrelated_users_only_see_permitted_data(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $sellers = [User::factory()->create(), User::factory()->create()];
        foreach ($sellers as $index => $seller) {
            $this->activateInventory($seller);
            $payload = $index === 0 ? $this->quotePayload([
                'quality_specifications' => 'Screen 18, moisture max 12.5%',
                'processing_method' => 'Natural',
                'destination' => 'Mombasa',
                'incoterm' => 'FOB',
                'available_from' => today()->addDays(5)->toDateString(),
                'expected_delivery_date' => today()->addDays(20)->toDateString(),
                'payment_terms' => 'Letter of credit',
                'packaging' => 'GrainPro',
                'quality_conditions' => 'Moisture at or below 12.5%',
                'inspection_conditions' => 'Pre-shipment inspection',
                'additional_conditions' => 'Subject to final sample approval',
                'notes' => 'Offer includes export documentation.',
            ]) : $this->quotePayload();
            $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $payload)->assertSessionHasNoErrors();
        }

        $otherRequest = LotRequest::query()->create($this->requestRecord($buyer, ['request_number' => 'BRQ-OTHER-'.strtoupper(Str::random(6))]));
        $otherRequestSeller = User::factory()->create();
        $this->activateInventory($otherRequestSeller);
        $this->actingAs($otherRequestSeller)->post(route('buyer-requests.quotes.store', $otherRequest), $this->quotePayload())->assertSessionHasNoErrors();

        $this->actingAs($buyer)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->where('quotes', [])
                ->has('buyerQuotes', 2)
                ->where('buyerQuotes.0.seller_user_id', $sellers[1]->id)
                ->where('buyerQuotes.0.seller_name', $sellers[1]->name)
                ->where('buyerQuotes.0.status', 'submitted')
                ->where('buyerQuotes.0.quantity', 1000)
                ->where('buyerQuotes.0.created_at', fn ($date) => filled($date))
                ->where('buyerQuotes.1.seller_user_id', $sellers[0]->id)
                ->where('buyerQuotes.1.seller_name', $sellers[0]->name)
                ->where('buyerQuotes.1.quality_specifications', 'Screen 18, moisture max 12.5%')
                ->where('buyerQuotes.1.processing_method', 'Natural')
                ->where('buyerQuotes.1.destination', 'Mombasa')
                ->where('buyerQuotes.1.incoterm', 'FOB')
                ->where('buyerQuotes.1.payment_terms', 'Letter of credit')
                ->where('buyerQuotes.1.packaging', 'GrainPro')
                ->where('buyerQuotes.1.quality_conditions', 'Moisture at or below 12.5%')
                ->where('buyerQuotes.1.inspection_conditions', 'Pre-shipment inspection')
                ->where('buyerQuotes.1.additional_conditions', 'Subject to final sample approval')
                ->where('buyerQuotes.1.notes', 'Offer includes export documentation.'));
        $this->actingAs($sellers[0])->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->has('quotes', 1)->where('quotes.0.seller_user_id', $sellers[0]->id)
                ->where('buyerQuotes', []));

        $firstSellerQuote = $request->quotes()->where('seller_user_id', $sellers[0]->id)->firstOrFail();
        $this->actingAs($sellers[0])->post(route('buyer-requests.quotes.withdraw', [$request, $firstSellerQuote]))
            ->assertSessionHasNoErrors();
        $this->assertSame('submitted', $request->quotes()->where('seller_user_id', $sellers[1]->id)->firstOrFail()->status);

        $this->actingAs($buyer)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->where('quotes', [])
                ->has('buyerQuotes', 2)
                ->where('buyerQuotes.0.status', 'submitted')
                ->where('buyerQuotes.0.seller_user_id', $sellers[1]->id)
                ->where('buyerQuotes.1.status', 'withdrawn')
                ->where('buyerQuotes.1.seller_user_id', $sellers[0]->id)
                ->where('buyerRequest.quote_count', 1));

        $this->actingAs($sellers[0])->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->where('canRecordOffer', true)
                ->has('quotes', 1)
                ->where('quotes.0.status', 'withdrawn')
                ->where('buyerQuotes', []));
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('quotes', 0)->where('buyerQuotes', []));
    }

    public function test_duplicate_quotes_and_cross_request_or_cross_seller_updates_are_denied(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $this->activateInventory($seller);
        $this->activateInventory($otherSeller);
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasNoErrors();
        $quote = LotRequestQuote::query()->firstOrFail();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasErrors('quote');
        $this->actingAs($otherSeller)->patch(route('buyer-requests.quotes.update', [$request, $quote]), $this->quotePayload())->assertForbidden();
        $otherRequest = LotRequest::query()->create($this->requestRecord($buyer));
        $this->actingAs($seller)->patch(route('buyer-requests.quotes.update', [$otherRequest, $quote]), $this->quotePayload())->assertNotFound();
        $this->assertDatabaseCount('lot_request_quotes', 1);
    }

    public function test_seller_can_withdraw_and_submit_a_replacement_while_buyer_keeps_both_records_and_is_notified(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $this->activateInventory($seller);
        $request = LotRequest::query()->create($this->requestRecord($buyer));

        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())
            ->assertSessionHasNoErrors();
        $firstQuote = LotRequestQuote::query()->firstOrFail();

        $this->actingAs($seller)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->where('canRecordOffer', true)
                ->has('quotes', 1)
                ->where('quotes.0.status', 'submitted')
                ->where('buyerRequest.quote_count', 1));

        $this->actingAs($seller)->post(route('buyer-requests.quotes.withdraw', [$request, $firstQuote]))
            ->assertSessionHasNoErrors();
        $firstQuote->refresh();
        $this->assertSame('withdrawn', $firstQuote->status);
        $this->assertNotNull($firstQuote->withdrawn_at);
        $this->assertDatabaseHas('lot_request_activities', [
            'lot_request_quote_id' => $firstQuote->id,
            'event_type' => 'quotation_withdrawn',
            'event_key' => 'quote-withdrawn-'.$firstQuote->id,
        ]);

        $this->actingAs($seller)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->has('quotes', 1)
                ->where('quotes.0.status', 'withdrawn')
                ->where('quotes.0.withdrawn_at', $firstQuote->withdrawn_at->toIso8601String())
                ->where('buyerRequest.quote_count', 0));

        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload(['unit_price' => 4.5]))
            ->assertSessionHasNoErrors();
        $replacement = LotRequestQuote::query()->latest('id')->firstOrFail();
        $this->assertNotSame((int) $firstQuote->id, (int) $replacement->id);
        $this->assertSame('submitted', $replacement->status);
        $this->assertSame(2, LotRequestQuote::query()->where('lot_request_id', $request->id)->count());

        $this->actingAs($buyer)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->has('buyerQuotes', 2)
                ->where('buyerQuotes.0.id', $replacement->id)
                ->where('buyerQuotes.0.status', 'submitted')
                ->where('buyerQuotes.1.id', $firstQuote->id)
                ->where('buyerQuotes.1.status', 'withdrawn')
                ->where('buyerRequest.quote_count', 1));

        $buyerRequestCard = $this->actingAs($buyer)->get(route('buyer-requests.index'));
        $buyerRequestCard->assertInertia(fn ($page) => $page->where('requests.data.0.quote_count', 1));

        $withdrawalActivity = $request->activity()->where('event_type', 'quotation_withdrawn')->firstOrFail();
        $withdrawalDelivery = $withdrawalActivity->deliveries()->where('user_id', $buyer->id)->firstOrFail();
        Queue::assertPushed(SendPurchaseWorkflowNotification::class, fn (SendPurchaseWorkflowNotification $job): bool => $job->deliveryId === $withdrawalDelivery->id);
        $this->assertDatabaseHas('lot_request_event_deliveries', [
            'lot_request_activity_id' => $withdrawalActivity->id,
            'user_id' => $buyer->id,
            'status' => 'queued',
        ]);
    }

    public function test_another_sellers_quote_does_not_hide_the_current_sellers_submission_form(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $firstSeller = User::factory()->create();
        $secondSeller = User::factory()->create();
        $this->activateInventory($firstSeller);
        $this->activateInventory($secondSeller);

        $this->actingAs($firstSeller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasNoErrors();

        $this->actingAs($secondSeller)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page
                ->where('canRecordOffer', true)
                ->has('quotes', 0));
    }

    public function test_seller_cannot_withdraw_another_sellers_quotation(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $owner = User::factory()->create();
        $otherSeller = User::factory()->create();
        $this->activateInventory($owner);
        $this->activateInventory($otherSeller);

        $this->actingAs($owner)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasNoErrors();
        $quote = LotRequestQuote::query()->firstOrFail();

        $this->actingAs($otherSeller)->post(route('buyer-requests.quotes.withdraw', [$request, $quote]))->assertForbidden();
        $this->assertSame('submitted', $quote->fresh()->status);
        $this->assertNull($quote->fresh()->withdrawn_at);
        $this->assertDatabaseMissing('lot_request_activities', ['lot_request_quote_id' => $quote->id, 'event_type' => 'quotation_withdrawn']);
    }

    public function test_active_quotation_count_is_scoped_per_purchase_request(): void
    {
        Queue::fake();
        $buyer = User::factory()->create();
        $requestOne = LotRequest::query()->create($this->requestRecord($buyer));
        $requestTwo = LotRequest::query()->create($this->requestRecord($buyer));
        $seller = User::factory()->create();
        $this->activateInventory($seller);

        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $requestOne), $this->quotePayload())->assertSessionHasNoErrors();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $requestTwo), $this->quotePayload())->assertSessionHasNoErrors();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.withdraw', [$requestOne, $requestOne->quotes()->first()]))->assertSessionHasNoErrors();

        $this->actingAs($buyer)->get(route('buyer-requests.index'))
            ->assertInertia(fn ($page) => $page->where('requests.data', function ($cards) use ($requestOne, $requestTwo): bool {
                $countsByRequest = collect($cards)->keyBy('id')->map(fn (array $card): int => (int) $card['quote_count']);

                return $countsByRequest[$requestOne->id] === 0 && $countsByRequest[$requestTwo->id] === 1;
            }));
    }

    public function test_historic_business_linked_quotation_remains_accessible_through_its_recorded_user_parties(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $business = BusinessProfile::query()->create([
            'user_id' => $seller->id,
            'business_name' => 'Historical Seller Business',
            'business_type' => 'exporter',
            'contact_email' => 'seller-history@example.test',
        ]);
        $request = LotRequest::query()->create($this->requestRecord($buyer));
        $quote = LotRequestQuote::query()->create([
            'lot_request_id' => $request->id,
            'business_profile_id' => $business->id,
            'seller_user_id' => $seller->id,
            'submitted_by_user_id' => $seller->id,
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 4.25,
            'total_value' => 4250,
            'currency' => 'USD',
            'status' => 'submitted',
            'current_version' => 1,
        ]);

        $this->actingAs($buyer)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('buyerQuotes', 1)->where('buyerQuotes.0.seller_user_id', $seller->id));
        $this->actingAs($seller)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('quotes', 1)->where('quotes.0.id', $quote->id));
        $this->assertDatabaseHas('lot_request_quotes', [
            'id' => $quote->id,
            'business_profile_id' => $business->id,
            'seller_user_id' => $seller->id,
        ]);
    }

    public function test_buyer_seller_negotiation_and_direct_signing_complete_without_administrator_approval(): void
    {
        Queue::fake();
        Storage::fake('local');
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $this->activateInventory($seller);
        $request = LotRequest::query()->create($this->requestRecord($buyer, [
            'origin' => 'Uganda', 'destination' => 'Rotterdam', 'incoterm' => 'FOB',
        ]));
        $quoteData = $this->quotePayload([
            'origin' => 'Uganda', 'destination' => 'Rotterdam', 'incoterm' => 'FOB',
            'expected_delivery_date' => today()->addDays(30)->toDateString(),
            'delivery_terms' => 'FOB Mombasa', 'payment_terms' => 'Documentary credit',
            'packaging' => '60 kg export bags', 'quality_conditions' => 'Moisture at or below 12.5%',
            'inspection_conditions' => 'Pre-shipment inspection',
        ]);
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $quoteData)->assertSessionHasNoErrors();
        $quote = LotRequestQuote::query()->firstOrFail();

        $this->actingAs($buyer)->post(route('buyer-requests.quotes.request-changes', [$request, $quote]), ['message' => 'Please revise the offered quantity.'])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('buyer-requests.quotes.update', [$request, $quote]), [...$quoteData, 'quantity' => 1100])->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post(route('buyer-requests.quotes.approve', [$request, $quote]), ['version' => 2])->assertSessionHasNoErrors();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.confirm-terms', [$request, $quote]))->assertSessionHasNoErrors();
        $agreement = PurchaseAgreement::query()->firstOrFail();
        $this->assertSame('awaiting_buyer_signature', $agreement->status);
        $this->assertSame((int) $buyer->id, (int) $agreement->agreement_data['buyer']['user_id']);
        $this->assertSame((int) $seller->id, (int) $agreement->agreement_data['seller']['user_id']);

        $terms = [
            'buyer_responsibilities' => 'Arrange payment as agreed.',
            'seller_responsibilities' => 'Deliver coffee in agreed condition.',
            'compliance_requirements' => 'Provide applicable origin documents.',
            'governing_law' => 'As mutually agreed by the parties.',
            'dispute_resolution' => 'Good-faith negotiation.',
        ];
        $this->actingAs($buyer)->patch(route('buyer-requests.agreements.terms', [$request, $agreement]), $terms)->assertSessionHasNoErrors();
        $signature = fn (string $role, User $user): array => [
            'party_role' => $role,
            'signer_name' => $user->name,
            'signature_representation' => $user->name,
            'consent_to_sign' => '1',
        ];
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('buyer-requests.show', $request))->assertForbidden();
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $signature('buyer', $seller))->assertForbidden();
        $this->actingAs($buyer)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $signature('buyer', $buyer))->assertSessionHasNoErrors();
        $this->assertSame('awaiting_seller_signature', $agreement->fresh()->status);
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $signature('seller', $seller))->assertSessionHasNoErrors();
        $agreement->refresh();
        $this->assertSame('fully_signed', $agreement->status);
        $this->assertNotEmpty($agreement->signed_document_hash);
        $this->assertSame($agreement->signed_document_hash, hash('sha256', Storage::disk('local')->get($agreement->signed_document_path)));
        $this->assertDatabaseCount('purchase_agreement_signatures', 2);
        $this->assertDatabaseHas('purchase_agreement_signatures', ['purchase_agreement_id' => $agreement->id, 'business_profile_id' => null]);
        $this->assertDatabaseMissing('purchase_due_diligence_reviews', ['purchase_agreement_id' => $agreement->id]);
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $signature('seller', $seller))->assertForbidden();
    }

    public function test_closed_requests_and_removed_administrator_review_routes_do_not_allow_extra_transaction_access(): void
    {
        $buyer = User::factory()->create();
        $request = LotRequest::query()->create($this->requestRecord($buyer, ['status' => 'closed']));
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('buyer-requests.show', $request))->assertForbidden();
        $this->actingAs($admin)->get('/admin/buyer-transactions')->assertNotFound();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function activateInventory(User $user): Inventory
    {
        return Inventory::query()->create([
            'user_id' => $user->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);
    }

    private function requestPayload(array $overrides = []): array
    {
        return array_merge([
            'submission_token' => (string) Str::uuid(),
            'crop_type' => 'Arabica',
            'quantity' => 1000,
            'unit' => 'kg',
        ], $overrides);
    }

    private function requestRecord(User $user, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $user->id,
            'created_by_user_id' => $user->id,
            'business_profile_id' => null,
            'crop_type' => 'Arabica',
            'quantity' => 1000,
            'unit' => 'kg',
            'amount' => null,
            'status' => 'published',
            'request_number' => 'BRQ-'.strtoupper(Str::random(10)),
            'submission_token' => (string) Str::uuid(),
            'published_at' => now(),
        ], $overrides);
    }

    private function quotePayload(array $overrides = []): array
    {
        return array_merge([
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 4.25,
            'currency' => 'USD',
        ], $overrides);
    }
}
