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
        foreach ($sellers as $seller) {
            $this->activateInventory($seller);
            $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload())->assertSessionHasNoErrors();
        }

        $this->actingAs($buyer)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('quotes', 2));
        $this->actingAs($sellers[0])->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('quotes', 1)->where('quotes.0.seller_user_id', $sellers[0]->id));
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('buyer-requests.show', $request))
            ->assertInertia(fn ($page) => $page->has('quotes', 0));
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
            ->assertInertia(fn ($page) => $page->has('quotes', 1)->where('quotes.0.seller_user_id', $seller->id));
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
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $signature('seller', $seller))->assertSessionHasErrors('signature');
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
