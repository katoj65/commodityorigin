<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Jobs\SendBuyerRequestMatchEmail;
use App\Mail\GenericMail;
use App\Models\BusinessMember;
use App\Models\BusinessProfile;
use App\Models\BuyerRequestNotificationDelivery;
use App\Models\CoffeeGrade;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\Market;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseAgreementSignature;
use App\Models\PurchaseDueDiligenceReview;
use App\Models\User;
use Database\Seeders\PurchaseDueDiligenceChecklistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use RuntimeException;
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

    public function test_guest_cannot_access_purchase_requests_or_transaction_review_pages(): void
    {
        $this->get(route('buyer-requests.index'))->assertRedirect(route('login'));
        $this->post(route('buyer-requests.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.buyer-transactions.index'))->assertRedirect(route('login'));
    }

    public function test_admin_publishes_request_for_selected_buyer_business_without_creating_accounts_or_orders(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $buyerBusiness = $this->business('Buyer Importers', 'buyer@example.test', 'importer');
        $usersBefore = User::query()->count();

        $response = $this->actingAs($admin)->post(route('buyer-requests.store'), $this->requestPayload([
            'business_profile_id' => $buyerBusiness->id,
            'quantity' => 4,
            'unit' => 'MT',
        ]));

        $request = LotRequest::query()->firstOrFail();
        $response->assertRedirect(route('buyer-requests.show', $request));
        $this->assertSame((int) $admin->id, (int) $request->user_id, 'The authenticated request creator is the requesting party.');
        $this->assertSame((int) $admin->id, (int) $request->created_by_user_id);
        $this->assertSame((int) $buyerBusiness->id, (int) $request->business_profile_id);
        $this->assertSame('published', $request->status);
        $this->assertSame('mt', $request->unit);
        $this->assertNotEmpty($request->request_number);
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_submission_token_prevents_duplicate_publication(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $payload = $this->requestPayload(['submission_token' => (string) Str::uuid()]);

        $this->actingAs($admin)->post(route('buyer-requests.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('buyer-requests.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame(1, LotRequest::query()->where('created_by_user_id', $admin->id)->count());
    }

    public function test_deleting_creator_does_not_delete_business_request_or_legacy_rfq_data(): void
    {
        $admin = $this->admin();
        $buyerBusiness = $this->business('Buyer Importers', 'buyer@example.test', 'importer');
        $this->actingAs($admin)->post(route('buyer-requests.store'), $this->requestPayload([
            'business_profile_id' => $buyerBusiness->id,
        ]))->assertSessionHasNoErrors();
        $request = LotRequest::query()->firstOrFail();

        $admin->delete();

        $this->assertDatabaseHas('lot_requests', ['id' => $request->id, 'user_id' => null, 'created_by_user_id' => null]);
        $this->assertSame((int) $buyerBusiness->id, (int) $request->fresh()->business_profile_id);
    }

    public function test_authenticated_business_participants_use_the_purchase_request_flow_without_transaction_roles(): void
    {
        $stakeholder = User::factory()->create(['role' => 'farmer']);
        $business = $this->business('Buyer Business', 'buyer-workflow@example.test', 'importer', $stakeholder);
        $request = LotRequest::query()->create($this->requestRecord($stakeholder, ['business_profile_id' => $business->id]));

        $this->actingAs($stakeholder)->get(route('buyer-requests.index'))->assertOk();
        $this->actingAs($stakeholder)->post(route('buyer-requests.store'), [])->assertSessionHasErrors('submission_token');
        $this->actingAs($stakeholder)->post(route('buy.store'), [])->assertSessionHasErrors();
        $this->actingAs($stakeholder)->get(route('buyer-requests.show', $request))->assertOk();
        $this->actingAs($stakeholder)->post(route('buyer-requests.quotes.store', $request), [])->assertSessionHasErrors();
        $this->actingAs($stakeholder)->get(route('rfq.index'))->assertForbidden();
        $this->actingAs($stakeholder)->post(route('rfq.store'), [])->assertForbidden();
        $this->actingAs($stakeholder)->post(route('buy.respond', $request), [])->assertRedirect(route('buyer-requests.show', $request));
        $this->actingAs($stakeholder)->post(route('lot.request.store'), [])->assertForbidden();
        $this->actingAs($stakeholder)->get(route('lot.request.show', $request))->assertForbidden();
        $this->actingAs($stakeholder)->put(route('lot.request.update', $request), [])->assertForbidden();
        $this->actingAs($stakeholder)->delete(route('lot.request.destroy', $request))->assertForbidden();

        $seller = User::factory()->create(['role' => 'exporter']);
        $sellerBusiness = $this->business('Seller Business', 'seller-workflow@example.test', 'exporter', $seller);
        $this->actingAs($seller)->get(route('buyer-requests.index'))->assertOk();
        $this->actingAs($seller)->get(route('buyer-requests.show', $request))->assertOk();
        $this->actingAs($seller)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $sellerBusiness->id])->assertSessionHasNoErrors();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload([
            'business_profile_id' => $sellerBusiness->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_inventory_match_aggregates_by_business_deduplicates_lots_and_uses_free_stock(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $sellerOwner = User::factory()->create(['role' => 'exporter']);
        $sellerMember = User::factory()->create(['role' => 'exporter']);
        $business = $this->business('Arabica Exporters', 'sales@example.test', 'exporter', $sellerOwner);
        BusinessMember::query()->create([
            'business_profile_id' => $business->id,
            'user_id' => $sellerMember->id,
            'first_name' => 'Seller', 'last_name' => 'Contact', 'gender' => 'Other',
            'date_of_birth' => '1990-01-01', 'id_number' => 'ID-TEST-1',
            'designation' => 'Sales', 'position' => 'Sales', 'telephone' => '+256700000001',
            'email' => 'contact@example.test', 'status' => 'active',
        ]);

        $lotOne = $this->lot($sellerOwner, 'AR-LOT-001');
        $lotTwo = $this->lot($sellerMember, 'AR-LOT-002');
        $listingOne = $this->listing($sellerOwner, $lotOne, 4000, 2000);
        $this->listing($sellerOwner, $lotOne, 12000, 0); // Duplicate lot listing must not inflate stock.
        $this->listing($sellerMember, $lotTwo, 4000, 3500); // available_quantity is already free stock.

        $otherSeller = User::factory()->create(['role' => 'exporter']);
        $otherBusiness = $this->business('Unmatched Seller', 'other@example.test', 'exporter', $otherSeller);
        $robusta = $this->lot($otherSeller, 'RB-LOT-001', 'Robusta');
        $this->listing($otherSeller, $robusta, 12000, 0);
        $fullyReserved = $this->lot($otherSeller, 'AR-LOT-003');
        $reservedListing = $this->listing($otherSeller, $fullyReserved, 12000, 12000);
        $reservedListing->update(['available_quantity' => null]);

        $this->actingAs($admin)->post(route('buyer-requests.store'), $this->requestPayload([
            'quantity' => 8,
            'unit' => 'MT',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('buyer_request_notification_deliveries', 1);
        $this->assertDatabaseHas('buyer_request_notification_deliveries', [
            'business_profile_id' => $business->id,
            'recipient' => 'sales@example.test',
            'status' => 'queued',
        ]);
        $this->assertDatabaseMissing('buyer_request_notification_deliveries', ['business_profile_id' => $otherBusiness->id]);
        Queue::assertPushed(SendBuyerRequestMatchEmail::class, 1);
        $this->assertSame('4000.00', $listingOne->fresh()->available_quantity);
        $this->assertSame('4000.00', Market::query()->where('lot_id', $lotTwo->id)->firstOrFail()->available_quantity);
        $this->assertSame('2000.00', $listingOne->fresh()->reserved_quantity);
    }

    public function test_seller_business_with_insufficient_aggregate_free_stock_is_not_notified(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $seller = User::factory()->create(['role' => 'exporter']);
        $business = $this->business('Small Exporter', 'small@example.test', 'exporter', $seller);
        $lot = $this->lot($seller, 'AR-LOT-010');
        $this->listing($seller, $lot, 9000, 1000);

        $this->actingAs($admin)->post(route('buyer-requests.store'), $this->requestPayload([
            'quantity' => 9.1,
            'unit' => 'MT',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('buyer_request_notification_deliveries', ['business_profile_id' => $business->id]);
        Queue::assertNothingPushed();
    }

    public function test_authorised_business_participant_submits_and_revises_quotation_without_transaction_roles(): void
    {
        $requester = User::factory()->create(['role' => 'farmer']);
        $buyerBusiness = $this->business('Buyer Business', 'buyer@example.test', 'importer', $requester);
        $request = LotRequest::query()->create($this->requestRecord($requester, ['business_profile_id' => $buyerBusiness->id]));
        $seller = User::factory()->create(['role' => 'exporter']);
        $business = $this->business('Seller Business', 'seller@example.test', 'exporter', $seller);
        $requesterOtherBusiness = $this->business('Requester Other Business', 'other-requester@example.test', 'exporter', $requester);

        $this->actingAs($requester)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $buyerBusiness->id])->assertForbidden();
        $this->actingAs($requester)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $requesterOtherBusiness->id])->assertForbidden();
        $this->actingAs($requester)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload([
            'business_profile_id' => $requesterOtherBusiness->id,
        ]))->assertForbidden();

        $this->actingAs($seller)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $business->id])->assertSessionHasNoErrors();
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload([
            'business_profile_id' => $business->id,
            'market_id' => 999999,
            'quantity' => 1,
            'unit' => 'MT',
        ]))->assertSessionHasNoErrors();

        $quote = LotRequestQuote::query()->firstOrFail();
        $this->assertSame((int) $business->id, (int) $quote->business_profile_id);
        $this->assertSame((int) $seller->id, (int) $quote->seller_user_id);
        $this->assertNull($quote->market_id);

        $this->actingAs($requester)->post(route('buyer-requests.quotes.request-changes', [$request, $quote]), ['message' => 'Please update the offered quantity.'])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('buyer-requests.quotes.update', [$request, $quote]), $this->quotePayload([
            'market_id' => 888888,
            'quantity' => 1500,
            'unit_price' => 4.5,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('4.5000', $quote->fresh()->unit_price);
        $this->assertNull($quote->fresh()->market_id);
        $this->actingAs($this->admin())->delete(route('lot.request.destroy', $request))->assertSessionHasErrors('request');
        $this->assertDatabaseHas('lot_requests', ['id' => $request->id]);
        $this->assertDatabaseCount('lot_request_quotes', 1);

        $otherRequest = LotRequest::query()->create($this->requestRecord($requester, ['business_profile_id' => $buyerBusiness->id]));
        $this->actingAs($seller)->patch(route('buyer-requests.quotes.update', [$otherRequest, $quote]), $this->quotePayload())->assertNotFound();
        $unrelatedUser = User::factory()->create(['role' => 'processor']);
        $this->actingAs($unrelatedUser)->patch(route('buyer-requests.quotes.update', [$request, $quote]), $this->quotePayload())->assertForbidden();
    }

    public function test_closed_request_cannot_receive_or_edit_a_new_seller_offer(): void
    {
        $requester = User::factory()->create(['role' => 'farmer']);
        $buyerBusiness = $this->business('Buyer Business', 'buyer@example.test', 'importer', $requester);
        $request = LotRequest::query()->create($this->requestRecord($requester, ['business_profile_id' => $buyerBusiness->id]));
        $seller = User::factory()->create(['role' => 'exporter']);
        $business = $this->business('Seller Business', 'seller@example.test', 'exporter', $seller);
        $this->actingAs($requester)->patch(route('buyer-requests.close', $request), ['status' => 'closed'])->assertSessionHasNoErrors();

        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload([
            'business_profile_id' => $business->id,
        ]))->assertForbidden();
        $this->assertDatabaseCount('lot_request_quotes', 0);

        $cancelledRequest = LotRequest::query()->create($this->requestRecord($requester, ['status' => 'cancelled', 'business_profile_id' => $buyerBusiness->id]));
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $cancelledRequest), $this->quotePayload([
            'business_profile_id' => $business->id,
        ]))->assertForbidden();
    }

    public function test_quotation_approval_creates_one_agreement_without_creating_an_order_or_reserving_stock(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create(['role' => 'farmer']);
        $buyerBusiness = $this->business('Buyer Business', 'buyer@example.test', 'importer', $buyer);
        $request = LotRequest::query()->create($this->requestRecord($buyer, ['business_profile_id' => $buyerBusiness->id]));
        $firstSeller = User::factory()->create(['role' => 'exporter']);
        $secondSeller = User::factory()->create(['role' => 'processor']);
        $firstBusiness = $this->business('First Seller', 'first@example.test', 'exporter', $firstSeller);
        $secondBusiness = $this->business('Second Seller', 'second@example.test', 'exporter', $secondSeller);

        foreach ([[$firstSeller, $firstBusiness], [$secondSeller, $secondBusiness]] as [$seller, $business]) {
            $this->actingAs($seller)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $business->id])->assertSessionHasNoErrors();
            $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $this->quotePayload([
                'business_profile_id' => $business->id,
            ]))->assertSessionHasNoErrors();
        }

        $quotes = LotRequestQuote::query()->orderBy('id')->get();
        $this->actingAs($buyer)->patch(route('buyer-requests.quotes.review', [$request, $quotes[0]]), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $quotes[0]->fresh()->status);
        $this->assertDatabaseCount('purchase_agreements', 1);

        $this->actingAs($buyer)->patch(route('buyer-requests.quotes.review', [$request, $quotes[1]]), ['status' => 'accepted'])
            ->assertSessionHasErrors('quote');
        $this->actingAs($admin)->patch(route('buyer-requests.quotes.review', [$request, $quotes[1]]), ['status' => 'accepted'])
            ->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, Market::query()->sum('reserved_quantity'));
    }

    public function test_buyer_seller_agreement_signing_and_admin_due_diligence_complete_the_transaction_lifecycle(): void
    {
        Queue::fake();
        Storage::fake('local');
        $buyer = User::factory()->create(['role' => 'farmer']);
        $seller = User::factory()->create(['role' => 'exporter']);
        $buyerBusiness = $this->business('Northstar Importers', 'buyer-ops@example.test', 'importer', $buyer);
        $sellerBusiness = $this->business('Highland Coffee Exporters', 'seller-ops@example.test', 'exporter', $seller);
        $buyerBusiness->update(['registration_number' => 'BUY-1001', 'country' => 'Kenya']);
        $sellerBusiness->update(['registration_number' => 'SEL-2002', 'country' => 'Uganda']);
        $buyerRepresentative = User::factory()->create(['role' => 'farmer']);
        BusinessMember::query()->create([
            'business_profile_id' => $buyerBusiness->id,
            'user_id' => $buyerRepresentative->id,
            'first_name' => 'Buyer', 'last_name' => 'Delegate', 'gender' => 'Other',
            'date_of_birth' => '1990-01-01', 'id_number' => 'BUY-DELEGATE-01',
            'designation' => 'Purchasing Manager', 'position' => 'Purchasing Manager',
            'telephone' => '+254700000001', 'email' => 'delegate@example.test', 'status' => 'active',
        ]);

        $this->actingAs($buyer)->post(route('buyer-requests.store'), $this->requestPayload([
            'business_profile_id' => $buyerBusiness->id,
            'crop_type' => 'Arabica', 'quantity' => 1000, 'unit' => 'kg',
            'origin' => 'Uganda', 'destination' => 'Rotterdam', 'incoterm' => 'FOB',
        ]))->assertSessionHasNoErrors();
        $request = LotRequest::query()->where('user_id', $buyer->id)->firstOrFail();

        $this->actingAs($seller)->post(route('buyer-requests.participate', $request), ['business_profile_id' => $sellerBusiness->id])->assertSessionHasNoErrors();
        $quoteInput = $this->quotePayload([
            'business_profile_id' => $sellerBusiness->id,
            'quantity' => 1000, 'unit' => 'kg', 'unit_price' => 4.5, 'currency' => 'USD',
            'origin' => 'Uganda', 'destination' => 'Rotterdam', 'incoterm' => 'FOB',
            'expected_delivery_date' => today()->addDays(45)->toDateString(),
            'delivery_terms' => 'FOB Mombasa', 'payment_terms' => 'Documentary credit, 30 days',
            'packaging' => '60 kg export bags', 'quality_conditions' => 'Screen 18, moisture at or below 12.5%',
            'inspection_conditions' => 'Independent pre-shipment inspection',
        ]);
        $this->actingAs($seller)->post(route('buyer-requests.quotes.store', $request), $quoteInput)->assertSessionHasNoErrors();
        $quote = LotRequestQuote::query()->firstOrFail();
        $this->assertDatabaseHas('lot_request_quote_versions', ['lot_request_quote_id' => $quote->id, 'version' => 1, 'status' => 'submitted']);

        $this->actingAs($buyerRepresentative)->post(route('buyer-requests.quotes.request-changes', [$request, $quote]), ['message' => 'Please revise the price to reflect the updated volume.'])->assertForbidden();
        $this->actingAs($buyer)->post(route('buyer-requests.quotes.request-changes', [$request, $quote]), ['message' => 'Please revise the price to reflect the updated volume.'])->assertSessionHasNoErrors();
        $this->assertSame('changes_requested', $quote->fresh()->status);
        $this->actingAs($seller)->patch(route('buyer-requests.quotes.update', [$request, $quote]), [...$quoteInput, 'unit_price' => 4.25])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lot_request_quote_versions', ['lot_request_quote_id' => $quote->id, 'version' => 2, 'status' => 'revised']);

        $this->actingAs($buyer)->post(route('buyer-requests.quotes.approve', [$request, $quote]), ['version' => 1])->assertSessionHasErrors('quote');
        $this->actingAs($buyer)->post(route('buyer-requests.quotes.approve', [$request, $quote]), ['version' => 2])->assertSessionHasNoErrors();
        $agreement = PurchaseAgreement::query()->firstOrFail();
        $this->assertSame(2, (int) $agreement->quoteVersion->version);
        $this->assertSame('awaiting_buyer_signature', $agreement->status);

        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('buyer-requests.agreements.terms', [$request, $agreement]), [
            'buyer_responsibilities' => 'Arrange payment as agreed.',
            'seller_responsibilities' => 'Deliver coffee in agreed condition.',
            'compliance_requirements' => 'Provide applicable origin and export documents.',
            'governing_law' => 'To be confirmed by the parties under the approved trade terms.',
            'dispute_resolution' => 'Good-faith negotiation followed by agreed arbitration.',
        ])->assertSessionHasNoErrors();
        $freshAgreement = $agreement->fresh();
        $this->assertSame($freshAgreement->agreement_hash, hash('sha256', Storage::disk('local')->get($freshAgreement->agreement_document_path)));

        $buyerSignature = [
            'party_role' => 'buyer', 'business_profile_id' => $buyerBusiness->id,
            'signer_name' => $buyerRepresentative->name, 'signature_representation' => $buyerRepresentative->name,
            'consent_to_sign' => '1',
        ];
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), [...$buyerSignature, 'party_role' => 'buyer'])->assertForbidden();
        $this->actingAs($buyerRepresentative)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), $buyerSignature)->assertSessionHasNoErrors();
        $this->assertSame('awaiting_seller_signature', $agreement->fresh()->status);
        $this->actingAs($admin)->patch(route('buyer-requests.agreements.terms', [$request, $agreement]), [
            'buyer_responsibilities' => 'Attempt to silently alter a signed version.',
        ])->assertForbidden();
        $this->actingAs($seller)->post(route('buyer-requests.agreements.sign', [$request, $agreement]), [
            'party_role' => 'seller', 'business_profile_id' => $sellerBusiness->id,
            'signer_name' => $seller->name, 'signature_representation' => $seller->name,
            'consent_to_sign' => true,
        ])->assertSessionHasNoErrors();
        $agreement->refresh();
        $this->assertSame('pending_due_diligence', $agreement->status);
        $this->assertNotEmpty($agreement->signed_document_hash);
        $this->assertSame($agreement->signed_document_hash, hash('sha256', Storage::disk('local')->get($agreement->signed_document_path)));
        $this->assertDatabaseCount('purchase_agreement_signatures', 2);

        $this->seed(PurchaseDueDiligenceChecklistSeeder::class);
        $this->actingAs($admin)->get(route('admin.buyer-transactions.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.buyer-transactions.review.start', $agreement))->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('admin.buyer-transactions.show', $agreement))->assertOk();
        $review = PurchaseDueDiligenceReview::query()->where('purchase_agreement_id', $agreement->id)->firstOrFail();
        $items = $review->items()->get();
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->actingAs($admin)->patch(route('admin.buyer-transactions.review.items.update', [$agreement, $item]), ['status' => 'verified', 'notes' => 'Evidence checked.'])->assertSessionHasNoErrors();
        }
        $this->actingAs($admin)->post(route('admin.buyer-transactions.review.request-information', $agreement), ['party_role' => 'buyer', 'message' => 'Upload the current business registration certificate.'])->assertSessionHasNoErrors();
        $this->assertSame('awaiting_information', $agreement->fresh()->status);
        $this->actingAs($buyerRepresentative)->post(route('buyer-requests.agreements.documents.store', [$request, $agreement]), [
            'title' => 'Current business registration', 'category' => 'business_registration',
            'file' => UploadedFile::fake()->create('registration.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_transaction_documents', ['purchase_agreement_id' => $agreement->id, 'business_profile_id' => $buyerBusiness->id]);
        $this->actingAs($admin)->post(route('admin.buyer-transactions.review.resume', $agreement))->assertSessionHasNoErrors();
        foreach ($items as $item) {
            $this->actingAs($admin)->patch(route('admin.buyer-transactions.review.items.update', [$agreement, $item]), ['status' => 'verified'])->assertSessionHasNoErrors();
        }
        $this->actingAs($admin)->post(route('admin.buyer-transactions.review.approve', $agreement), ['review_notes' => 'Identity, signatures and trade documents checked.'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.buyer-transactions.acknowledge', $agreement), ['review_notes' => 'Transaction acknowledged for subsequent fulfilment tracking.'])->assertSessionHasNoErrors();
        $this->assertSame('acknowledged', $agreement->fresh()->status);
        $this->assertDatabaseCount('purchase_transaction_acknowledgements', 1);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('purchase_agreement_signatures', 2);
    }

    public function test_matching_notification_is_idempotent_and_admin_can_retry_failed_delivery(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $seller = User::factory()->create(['role' => 'exporter']);
        $business = $this->business('Seller Business', 'notify@example.test', 'exporter', $seller);
        $lot = $this->lot($seller, 'AR-LOT-030');
        $this->listing($seller, $lot, 12000, 0);
        $request = LotRequest::query()->create($this->requestRecord($admin, ['quantity' => 5, 'unit' => 'mt']));
        $delivery = BuyerRequestNotificationDelivery::query()->create([
            'lot_request_id' => $request->id,
            'business_profile_id' => $business->id,
            'recipient' => 'notify@example.test',
            'status' => 'failed',
            'attempts' => 5,
            'last_error' => 'Temporary mail provider failure',
        ]);

        $this->actingAs($admin)->post(route('buyer-requests.notifications.retry', $request))->assertSessionHasNoErrors();
        Queue::assertPushed(SendBuyerRequestMatchEmail::class, 1);
        $this->assertSame('queued', $delivery->fresh()->status);
        $this->assertNull($delivery->fresh()->last_error);
    }

    public function test_notification_job_sends_once_and_does_not_send_twice_when_duplicate_jobs_run(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $business = $this->business('Seller Business', 'notify@example.test', 'exporter');
        $request = LotRequest::query()->create($this->requestRecord($admin, ['crop_type' => 'Robusta']));
        $delivery = BuyerRequestNotificationDelivery::query()->create([
            'lot_request_id' => $request->id,
            'business_profile_id' => $business->id,
            'recipient' => 'notify@example.test',
            'status' => 'queued',
        ]);

        (new SendBuyerRequestMatchEmail($delivery->id))->handle();
        (new SendBuyerRequestMatchEmail($delivery->id))->handle();

        Mail::assertSent(GenericMail::class, 1);
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempts);
        $this->assertNotNull($delivery->fresh()->sent_at);
    }

    public function test_duplicate_job_does_not_send_while_another_worker_owns_the_delivery(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $business = $this->business('Seller Business', 'notify@example.test', 'exporter');
        $request = LotRequest::query()->create($this->requestRecord($admin));
        $delivery = BuyerRequestNotificationDelivery::query()->create([
            'lot_request_id' => $request->id,
            'business_profile_id' => $business->id,
            'recipient' => 'notify@example.test',
            'status' => 'sending',
            'attempts' => 1,
        ]);

        (new SendBuyerRequestMatchEmail($delivery->id))->handle();

        Mail::assertNothingSent();
        $this->assertSame('sending', $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempts);
    }

    public function test_failed_email_is_retryable_and_does_not_remove_published_request(): void
    {
        $admin = $this->admin();
        $business = $this->business('Seller Business', 'notify@example.test', 'exporter');
        $request = LotRequest::query()->create($this->requestRecord($admin));
        $delivery = BuyerRequestNotificationDelivery::query()->create([
            'lot_request_id' => $request->id,
            'business_profile_id' => $business->id,
            'recipient' => 'notify@example.test',
            'status' => 'queued',
        ]);

        Mail::shouldReceive('to')->once()->with('notify@example.test')->andThrow(new RuntimeException('SMTP unavailable'));
        try {
            (new SendBuyerRequestMatchEmail($delivery->id))->handle();
            $this->fail('Expected the mail transport error to be rethrown for queue retry.');
        } catch (RuntimeException $exception) {
            $this->assertSame('SMTP unavailable', $exception->getMessage());
        }

        $this->assertSame('queued', $delivery->fresh()->status);
        $this->assertSame('published', $request->fresh()->status);
        $this->assertDatabaseHas('lot_requests', ['id' => $request->id]);
        $this->assertSame(1, $delivery->fresh()->attempts);
    }

    public function test_legacy_lot_request_creation_uses_canonical_admin_workflow(): void
    {
        Queue::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('lot.request.store'), [
            'crop_type' => 'Arabica',
            'variety' => 'Bugisu',
            'grade' => 'AA',
            'quantity' => 3000,
            'amount' => 12000,
        ])->assertRedirect();

        $request = LotRequest::query()->firstOrFail();
        $this->assertNotEmpty($request->request_number);
        $this->assertNotNull($request->submission_token);
        $this->assertSame('published', $request->status);
        $this->assertSame((int) $admin->id, (int) $request->user_id);
        $this->assertSame((int) $admin->id, (int) $request->created_by_user_id);
    }

    public function test_legacy_rfq_creation_uses_same_canonical_workflow(): void
    {
        Queue::fake();
        $admin = $this->admin();
        \App\Models\CropGradeMetadata::query()->create(['slug' => 'aa', 'name' => 'AA', 'is_active' => true]);

        $this->actingAs($admin)->post(route('rfq.store'), [
            'crop_type' => 'Arabica',
            'grade' => 'AA',
            'quantity' => 2,
            'amount' => 8000,
            'incoterm' => 'FOB',
            'port' => 'Rotterdam',
        ])->assertRedirect();

        $request = LotRequest::query()->firstOrFail();
        $this->assertSame('BRQ-'.now()->format('Y'), substr($request->request_number, 0, 8));
        $this->assertSame('Rotterdam', $request->destination);
        $this->assertSame('FOB', $request->incoterm);
        $this->assertSame('4000.0000', $request->target_price);
        $this->assertSame('USD', $request->currency);
        $this->assertSame((int) $admin->id, (int) $request->created_by_user_id);
        $this->assertSame((int) $admin->id, (int) $request->user_id);
    }

    public function test_feature_migrations_refuse_data_loss_rollback_when_requests_exist(): void
    {
        $admin = $this->admin();
        $request = LotRequest::query()->create($this->requestRecord($admin));

        foreach ([
            '2026_12_09_090000_extend_lot_requests_for_buyer_requests.php',
            '2026_12_09_090100_create_lot_request_quotes_table.php',
            '2026_12_09_090200_create_buyer_request_notification_deliveries_table.php',
        ] as $filename) {
            $migration = require database_path('migrations/'.$filename);

            try {
                $migration->down();
                $this->fail("Expected {$filename} to refuse a data-loss rollback.");
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Cannot safely roll back Buyer Requests', $exception->getMessage());
            }
        }

        $this->assertDatabaseHas('lot_requests', ['id' => $request->id]);
        $this->assertDatabaseCount('lot_request_quotes', 0);
        $this->assertDatabaseCount('buyer_request_notification_deliveries', 0);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function business(string $name, string $email, string $type, ?User $owner = null): BusinessProfile
    {
        $owner ??= User::factory()->create(['role' => 'exporter']);

        return BusinessProfile::query()->create([
            'user_id' => $owner->id,
            'business_name' => $name,
            'business_type' => $type,
            'contact_email' => $email,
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
            'business_profile_id' => 1,
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 4.25,
            'currency' => 'USD',
        ], $overrides);
    }

    private function lot(User $seller, string $number, string $variety = 'Arabica'): Lot
    {
        return Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => $number,
            'process' => 'Washed',
            'grade' => 'AA',
            'variety' => $variety,
            'origin' => 'Uganda',
            'screen' => '18',
            'quantity_bags' => 200,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 12000,
            'status' => 'available',
        ]);
    }

    private function listing(User $seller, Lot $lot, float $available, float $reserved): Market
    {
        return Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => $lot->lot_number,
            'quantity' => $available,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.5,
            'status' => 'live',
            'is_public' => true,
        ]);
    }
}
