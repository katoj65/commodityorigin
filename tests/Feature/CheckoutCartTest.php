<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\CartAddRequestReceipt;
use App\Models\CartItem;
use App\Models\CropVarietyMetadata;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\Market;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_buy_cart_checkout_submits_a_listing_request_without_order_or_reservation(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 55, 'minimum_order_quantity' => 5]);
        CropVarietyMetadata::query()->create(['name' => 'Arabica', 'slug' => 'arabica', 'is_active' => true]);
        $token = (string) Str::uuid();

        $payload = [
            'cartable_type' => 'market', 'cartable_id' => $listing->id, 'quantity' => '8.50',
            'submission_token' => $token,
            'requirements' => [
                'crop_type' => 'Arabica', 'destination' => 'Mombasa', 'preferred_delivery_date' => now()->addMonth()->toDateString(),
                'packaging' => '60 kg jute bags', 'notes' => 'Please confirm export packaging.',
            ],
        ];

        $this->actingAs($buyer)->post(route('checkout.items.store'), $payload)->assertRedirect(route('checkout.index'));
        $item = CartItem::query()->where('user_id', $buyer->id)->firstOrFail();
        $this->assertSame((int) $listing->id, (int) $item->cartable_id);
        $this->assertSame((int) $listing->lot_id, (int) $item->physical_lot_id);
        $this->assertSame(8.5, (float) $item->quantity);
        $this->assertSame('USD', $item->currency);
        $this->assertSame('60 kg jute bags', $item->requirements['packaging']);
        $this->assertSame((int) $seller->id, $item->listing_snapshot['seller_id']);
        $this->assertSame((int) $listing->lot_id, $item->listing_snapshot['physical_lot_id']);
        $this->assertSame('4.80', (string) $item->listing_snapshot['unit_price']);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('lot_request_event_deliveries')->count(), 'Private cart additions must not notify listing sellers.');
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame(55.0, (float) $listing->fresh()->available_quantity);

        // Replaying the same browser submission cannot add the quantity twice.
        $this->actingAs($buyer)->post(route('checkout.items.store'), $payload)->assertRedirect(route('checkout.index'));
        $this->assertSame(1, CartItem::query()->where('user_id', $buyer->id)->count());
        $this->assertSame(8.5, (float) $item->fresh()->quantity);

        $this->assertSame('/cart', parse_url(route('checkout.index'), PHP_URL_PATH));
        $this->actingAs($buyer)->get('/cart')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Checkout/CartPage')
            ->where('items.0.cartable_id', $listing->id)
            ->where('items.0.physical_lot_id', $listing->lot_id)
            ->where('items.0.physical_lot_reference', $listing->lot->lot_number)
            ->where('items.0.quantity', 8.5)
            ->where('items.0.currency', 'USD'));

        $this->assertSame('/checkout', parse_url(route('checkout.confirmation'), PHP_URL_PATH));
        $this->actingAs($buyer)->get('/checkout')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Checkout/CoffeePreparation')
            ->has('idempotencyKey')
            ->where('items.0.delivery_destination', 'Mombasa'));

        $this->actingAs($buyer)->post(route('checkout.requests.store'), ['confirm_terms' => true])->assertRedirect();
        $request = LotRequest::query()->where('market_id', $listing->id)->firstOrFail();
        $this->assertSame((int) $buyer->id, (int) $request->created_by_user_id);
        $this->assertSame('8.50', number_format((float) $request->quantity, 2, '.', ''));
        $this->assertSame('Mombasa', $request->destination);
        $this->assertStringContainsString('60 kg jute bags', $request->notes);
        $this->assertStringContainsString('Please confirm export packaging.', $request->notes);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'status' => CartItem::STATUS_REQUEST_SUBMITTED, 'lot_request_id' => $request->id]);
        $this->assertSame(0, Order::query()->count());
        $this->assertDatabaseHas('lot_request_event_deliveries', ['user_id' => $seller->id, 'channel' => 'in_app']);
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame(55.0, (float) $listing->fresh()->available_quantity);

        // Repeated checkout submission resolves to the existing request; it never duplicates it.
        $this->actingAs($buyer)->post(route('checkout.requests.store'), ['confirm_terms' => true])->assertRedirect();
        $this->assertSame(1, LotRequest::query()->where('market_id', $listing->id)->count());
    }

    public function test_cart_add_and_quantity_updates_enforce_listing_minimum_and_available_stock(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 12, 'minimum_order_quantity' => 5]);

        $this->actingAs($buyer)->from(route('buy.listing', $listing->id))->post(route('checkout.items.store'), [
            'cartable_type' => 'market', 'cartable_id' => $listing->id, 'quantity' => 4,
        ])->assertSessionHasErrors('quantity');
        $this->actingAs($buyer)->post(route('checkout.items.store'), [
            'cartable_type' => 'market', 'cartable_id' => $listing->id, 'quantity' => 12.01,
        ])->assertSessionHasErrors('quantity');

        $item = app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 6);
        $this->actingAs($buyer)->postJson(route('checkout.items.store'), [
            'cartable_type' => 'market',
            'cartable_id' => $listing->id,
            'quantity' => 7,
            'submission_token' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->actingAs($buyer)->patch(route('checkout.items.update', $item), ['quantity' => 4])->assertSessionHasErrors('quantity');
        $this->actingAs($buyer)->patch(route('checkout.items.update', $item), ['quantity' => 12.01])->assertSessionHasErrors('quantity');
        $this->assertSame(6.0, (float) $item->fresh()->quantity);
    }

    public function test_chat_json_add_returns_the_real_cart_result_and_replay_does_not_duplicate_quantity(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 25, 'minimum_order_quantity' => 5]);
        $token = (string) Str::uuid();
        $payload = [
            'cartable_type' => 'market',
            'cartable_id' => $listing->id,
            'quantity' => 8.5,
            'submission_token' => $token,
        ];

        $response = $this->actingAs($buyer)->postJson(route('checkout.items.store'), $payload);
        $response->assertOk()
            ->assertJsonPath('submitted_quantity', 8.5)
            ->assertJsonPath('accepted_quantity', 8.5)
            ->assertJsonPath('listing.id', $listing->id)
            ->assertJsonPath('listing.reference', $listing->lot->lot_number)
            ->assertJsonPath('listing.price', 4.8)
            ->assertJsonPath('listing.currency', 'USD')
            ->assertJsonPath('cart.url', route('checkout.index'))
            ->assertJsonPath('idempotent_replay', false);

        $this->actingAs($buyer)->postJson(route('checkout.items.store'), $payload)
            ->assertOk()
            ->assertJsonPath('accepted_quantity', 8.5)
            ->assertJsonPath('idempotent_replay', true);
        $this->assertSame(1, CartItem::query()->where('user_id', $buyer->id)->count());
        $this->assertSame(1, CartAddRequestReceipt::query()->where('request_token', $token)->count());
        $this->assertSame(8.5, (float) CartItem::query()->where('user_id', $buyer->id)->value('quantity'));
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame(25.0, (float) $listing->fresh()->available_quantity);
    }

    public function test_cart_add_token_rejects_different_user_listing_quantity_or_requirements(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $firstListing = $this->listing($seller, ['available_quantity' => 50, 'minimum_order_quantity' => 5]);
        $secondListing = $this->listing($seller, ['available_quantity' => 50, 'minimum_order_quantity' => 5]);
        $token = (string) Str::uuid();
        $payload = [
            'cartable_type' => 'market',
            'cartable_id' => $firstListing->id,
            'quantity' => 5,
            'requirements' => ['destination' => 'Dubai'],
            'submission_token' => $token,
        ];

        $this->actingAs($buyer)->postJson(route('checkout.items.store'), $payload)->assertOk();
        $this->actingAs($buyer)->postJson(route('checkout.items.store'), [...$payload, 'quantity' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors('submission_token');
        $this->actingAs($buyer)->postJson(route('checkout.items.store'), [...$payload, 'cartable_id' => $secondListing->id])
            ->assertUnprocessable()->assertJsonValidationErrors('submission_token');
        $this->actingAs($buyer)->postJson(route('checkout.items.store'), [...$payload, 'requirements' => ['destination' => 'Mombasa']])
            ->assertUnprocessable()->assertJsonValidationErrors('submission_token');
        $this->actingAs($otherBuyer)->postJson(route('checkout.items.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('submission_token');

        $this->assertSame(1, CartItem::query()->where('user_id', $buyer->id)->count());
        $this->assertSame(5.0, (float) CartItem::query()->where('user_id', $buyer->id)->value('quantity'));
        $this->assertSame(1, CartAddRequestReceipt::query()->count());
    }

    public function test_replay_after_cart_item_removal_returns_saved_result_without_readding_item(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 20, 'minimum_order_quantity' => 5]);
        $payload = [
            'cartable_type' => 'market',
            'cartable_id' => $listing->id,
            'quantity' => 5,
            'submission_token' => (string) Str::uuid(),
        ];

        $first = $this->actingAs($buyer)->postJson(route('checkout.items.store'), $payload)->assertOk();
        CartItem::query()->where('user_id', $buyer->id)->delete();

        $replay = $this->actingAs($buyer)->postJson(route('checkout.items.store'), $payload)->assertOk()
            ->assertJsonPath('idempotent_replay', true)
            ->assertJsonPath('accepted_quantity', 5);

        $this->assertSame($first->json('listing'), $replay->json('listing'));
        $this->assertSame(0, CartItem::query()->where('user_id', $buyer->id)->count());
    }

    public function test_chat_json_add_returns_validation_errors_for_a_listing_that_is_no_longer_available(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 20, 'minimum_order_quantity' => 5]);

        // The card can be a historical discovery snapshot; the cart action must recheck now.
        $listing->update(['available_quantity' => 0]);

        $this->actingAs($buyer)->postJson(route('checkout.items.store'), [
            'cartable_type' => 'market',
            'cartable_id' => $listing->id,
            'quantity' => 5,
            'submission_token' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_cart_add_rejects_expired_and_mismatched_owner_listings(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create();
        $expired = $this->listing($seller, ['metadata' => ['type' => 'Arabica', 'offer_expires_at' => now()->subDay()->toDateString()]]);
        $mismatched = $this->listing($seller);
        $mismatched->update(['user_id' => $otherSeller->id]);
        $draftLot = $this->listing($seller);
        $draftLot->lot()->update(['status' => 'draft']);

        foreach ([$expired, $mismatched, $draftLot] as $listing) {
            $this->actingAs($buyer)->postJson(route('checkout.items.store'), [
                'cartable_type' => 'market',
                'cartable_id' => $listing->id,
                'quantity' => 5,
                'submission_token' => (string) Str::uuid(),
            ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_cart_keeps_price_snapshot_and_checkout_uses_current_listing_price_after_change(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['price_per_unit' => 4.8]);
        $item = app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 10);
        $listing->update(['price_per_unit' => 5.2]);

        $this->actingAs($buyer)->get(route('checkout.index'))->assertInertia(fn ($page) => $page
            ->where('items.0.unit_price', 4.8)
            ->where('items.0.current_price', 5.2)
            ->where('items.0.line_total', 48)
            ->where('items.0.current_line_total', 52));

        $this->actingAs($buyer)->post(route('checkout.requests.store'), ['confirm_terms' => true])->assertRedirect();
        $purchaseRequest = LotRequest::query()->where('market_id', $listing->id)->firstOrFail();
        $this->assertSame('5.20', number_format((float) $purchaseRequest->target_price, 2, '.', ''));
        $this->assertSame('USD', $purchaseRequest->currency);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, (int) $listing->fresh()->reserved_quantity);
    }

    public function test_checkout_rejects_a_listing_that_loses_its_physical_lot_link_after_adding(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller);
        app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 10);
        $listing->update(['lot_id' => null]);

        $this->actingAs($buyer)->get(route('checkout.confirmation'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error', 'A listing or linked physical lot changed. Remove it or return to the Buy page before continuing.');
        $this->assertSame(0, LotRequest::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    public function test_only_currently_discoverable_listings_can_be_added_to_the_cart(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $unlinked = $this->listing($seller, [
            'minimum_order_quantity' => 50,
            'metadata' => ['offer_expires_at' => now()->subDay()->toDateString()],
        ], false);
        $this->actingAs($buyer)->post(route('checkout.items.store'), ['cartable_type' => 'market', 'cartable_id' => $unlinked->id, 'quantity' => 5])->assertSessionHasErrors('quantity');

        $private = $this->listing($seller, ['is_public' => false]);
        $this->actingAs($buyer)->post(route('checkout.items.store'), ['cartable_type' => 'market', 'cartable_id' => $private->id, 'quantity' => 5])->assertSessionHasErrors('quantity');

        $sold = $this->listing($seller, ['status' => 'sold']);
        $this->actingAs($buyer)->post(route('checkout.items.store'), ['cartable_type' => 'market', 'cartable_id' => $sold->id, 'quantity' => 5])->assertSessionHasErrors('quantity');

        $own = $this->listing($buyer);
        $this->actingAs($buyer)->post(route('checkout.items.store'), ['cartable_type' => 'market', 'cartable_id' => $own->id, 'quantity' => 5])->assertSessionHasErrors('quantity');
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_cart_items_are_scoped_to_owner_and_can_be_removed_or_cleared(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $first = $this->listing($seller);
        $second = $this->listing($seller);
        $item = app(CartService::class)->addItem($buyer->id, 'market', $first->id, 10);
        app(CartService::class)->addItem($buyer->id, 'market', $second->id, 10);

        $this->actingAs($other)->patch(route('checkout.items.update', $item), ['quantity' => 20])->assertForbidden();
        $this->actingAs($other)->delete(route('checkout.items.destroy', $item))->assertForbidden();
        $this->assertSame(2, CartItem::query()->where('user_id', $buyer->id)->count());

        $this->actingAs($buyer)->delete(route('checkout.items.destroy', $item))->assertRedirect();
        $this->assertSame(1, CartItem::query()->where('user_id', $buyer->id)->count());
        $this->actingAs($buyer)->delete(route('checkout.clear'))->assertRedirect();
        $this->assertSame(0, CartItem::query()->where('user_id', $buyer->id)->where('status', 'active')->count());
    }

    public function test_a_direct_market_order_cannot_bypass_quotation_and_agreement_workflow(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller);
        app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 10);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CheckoutService::class)->placeOrder($buyer, 'card', []);
    }

    public function test_complete_purchase_on_confirmation_creates_order_and_order_item_and_reserves_listing_stock(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 42, 'minimum_order_quantity' => 5]);
        $item = app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 8.5, [
            'destination' => 'Mombasa, Kenya',
            'preferred_delivery_date' => now()->addMonth()->toDateString(),
            'packaging' => 'GrainPro',
            'notes' => 'Contact buyer before dispatch.',
        ]);
        $token = (string) Str::uuid();

        $this->actingAs($buyer)->post(route('checkout.placeOrder'), ['confirm_terms' => true, 'idempotency_key' => $token])
            ->assertRedirect(route('orders.index'));

        $order = Order::query()->where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame((int) $seller->id, (int) $order->seller_id);
        $this->assertSame('pending', $order->status);
        $this->assertSame('confirmed', $order->payment_status);
        $this->assertNotNull($order->payment_id);
        $this->assertSame('confirmed', $order->payment->status);
        $this->assertTrue($order->payment->is_demo);
        $this->assertSame('scheduled', $order->sellerSettlement->status);
        $this->assertSame('USD', $order->currency);
        $this->assertSame('40.8000', number_format((float) $order->total_amount, 4, '.', ''));
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'market_id' => $listing->id,
            'lot_id' => $listing->lot_id,
            'quantity' => '8.50',
            'unit' => 'kg',
            'unit_price' => '4.8000',
            'subtotal' => '40.8000',
        ]);
        $this->assertSame('Mombasa, Kenya', $order->delivery_address);
        $this->assertStringContainsString('Packaging: GrainPro', $order->buyer_notes);
        $this->assertStringContainsString('Contact buyer before dispatch.', $order->buyer_notes);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'status' => CartItem::STATUS_ORDERED]);
        $this->assertSame(33.5, (float) $listing->fresh()->available_quantity);
        $this->assertSame(8.5, (float) $listing->fresh()->reserved_quantity);
        $this->assertSame(0, LotRequest::query()->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->id,
            'type' => 'order.created',
            'source_type' => Order::class,
            'source_id' => $order->id,
        ]);
        $this->actingAs($buyer)->get(route('checkout.orderConfirmed', ['orders' => [$order->id]]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout/OrderConfirmed')
                ->where('orders.0.order_reference', $order->order_reference)
                ->where('orders.0.items.0.lot_id', $listing->lot_id));
        $this->actingAs($seller)->get(route('orders.show', $order))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();

        // Replaying the completed cart cannot create another order or reserve stock twice.
        $this->actingAs($buyer)->from(route('checkout.confirmation'))
            ->post(route('checkout.placeOrder'), ['confirm_terms' => true, 'idempotency_key' => $token])
            ->assertRedirect(route('orders.index'));
        $this->assertSame(1, Order::query()->where('buyer_id', $buyer->id)->count());
        $this->assertSame(33.5, (float) $listing->fresh()->available_quantity);
        $this->assertSame(8.5, (float) $listing->fresh()->reserved_quantity);
    }

    public function test_complete_purchase_rejects_below_minimum_or_unavailable_quantity_without_partial_order(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 10, 'minimum_order_quantity' => 5]);
        $item = app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 5);
        // Simulate a stale/legacy cart record to retain checkout's independent guard.
        $item->update(['quantity' => 4]);

        $this->actingAs($buyer)->from(route('checkout.confirmation'))
            ->post(route('checkout.placeOrder'), ['confirm_terms' => true, 'idempotency_key' => (string) Str::uuid()])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHasErrors('quantity');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);

        $item->update(['quantity' => 11]);
        $this->actingAs($buyer)->from(route('checkout.confirmation'))
            ->post(route('checkout.placeOrder'), ['confirm_terms' => true, 'idempotency_key' => (string) Str::uuid()])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHasErrors('quantity');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(10.0, (float) $listing->fresh()->available_quantity);
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);
    }

    public function test_cancelling_pending_coffee_order_releases_its_stock_reservation(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller, ['available_quantity' => 20, 'minimum_order_quantity' => 5]);
        app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 7.25);

        $this->actingAs($buyer)->post(route('checkout.placeOrder'), ['confirm_terms' => true, 'idempotency_key' => (string) Str::uuid()])->assertRedirect(route('orders.index'));
        $order = Order::query()->where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(12.75, (float) $listing->fresh()->available_quantity);
        $this->assertSame(7.25, (float) $listing->fresh()->reserved_quantity);

        $this->actingAs($seller)->patch(route('orders.update', $order), ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->sellerSettlement->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertSame(20.0, (float) $listing->fresh()->available_quantity);
        $this->assertSame(0.0, (float) $listing->fresh()->reserved_quantity);
    }

    public function test_cart_migration_refuses_rollback_while_a_listing_snapshot_is_preserved(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listing($seller);
        $item = app(CartService::class)->addItem($buyer->id, 'market', $listing->id, 10, ['destination' => 'Mombasa']);
        $migration = require database_path('migrations/2026_12_15_100000_extend_cart_items_for_coffee_requests.php');

        try {
            $migration->down();
            $this->fail('The migration should refuse to discard cart purchase requirements and listing snapshots.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Cannot safely roll back cart purchase requirements', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('cart_items', 'listing_snapshot'));
        $this->assertTrue(Schema::hasColumn('cart_items', 'requirements'));
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'user_id' => $buyer->id]);
        $this->assertSame((int) $listing->id, (int) $item->fresh()->listing_snapshot['listing_id']);
    }

    private function listing(User $seller, array $overrides = [], bool $linkLot = true): Market
    {
        $lot = $linkLot ? Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-'.strtoupper(Str::random(10)),
            'lot_name' => 'Cart test coffee',
            'process' => 'Washed',
            'grade' => 'AA',
            'quantity_bags' => 50,
            'bag_weight_kg' => 60,
            'net_weight_kg' => 3000,
            'status' => 'listing_ready',
            'origin' => 'Uganda',
            'region' => 'Central',
            'variety' => 'SL14',
        ]) : null;

        return Market::query()->create(array_merge([
            'lot_id' => $lot?->id,
            'user_id' => $seller->id,
            'lot_code' => 'LIST-'.strtoupper(Str::random(10)),
            'title' => 'Coffee Cart Test Lot',
            'description' => 'Verified physical coffee lot',
            'quantity' => 100,
            'available_quantity' => 42,
            'reserved_quantity' => 0,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => 4.8,
            'minimum_order_quantity' => 5,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Arabica', 'origin' => 'Uganda', 'process' => 'Washed'],
        ], $overrides));
    }
}
