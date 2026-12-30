<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureProfileIsComplete;
use App\Models\CartItem;
use App\Models\Lot;
use App\Models\Market;
use App\Models\Payment;
use App\Models\SellerSettlement;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DemoCoffeeCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_one_demo_payment_creates_one_order_and_settlement_per_seller(): void
    {
        $buyer = User::factory()->create();
        $sellerA = User::factory()->create();
        $sellerB = User::factory()->create();
        $first = $this->listing($sellerA, 'A', 5);
        $second = $this->listing($sellerA, 'B', 7);
        $third = $this->listing($sellerB, 'C', 10);
        $this->cartItem($buyer, $first, 100);
        $this->cartItem($buyer, $second, 50);
        $this->cartItem($buyer, $third, 100);
        $token = (string) Str::uuid();
        $before = now();

        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, $token);

        $this->assertSame('confirmed', $payment->status);
        $this->assertTrue($payment->is_demo);
        $this->assertSame(1850.0, (float) $payment->amount);
        $this->assertSame(2, $payment->orders->count());
        $this->assertSame(2, SellerSettlement::query()->count());
        $this->assertSame(2, $payment->orders->pluck('seller_id')->unique()->count());
        $this->assertSame(3, $payment->orders->sum(fn ($order) => $order->items->count()));
        $sellerAOrder = $payment->orders->where('seller_id', $sellerA->id)->first();
        $sellerBOrder = $payment->orders->where('seller_id', $sellerB->id)->first();
        $this->assertSame(2, $sellerAOrder->items->count());
        $this->assertSame(850.0, (float) $sellerAOrder->total_amount);
        $this->assertSame(1000.0, (float) $sellerBOrder->total_amount);

        foreach ($payment->orders as $order) {
            $this->assertSame($payment->id, (int) $order->payment_id);
            $this->assertSame('confirmed', $order->payment_status);
            $settlement = $order->sellerSettlement;
            $this->assertNotNull($settlement);
            $this->assertSame($payment->id, (int) $settlement->payment_id);
            $this->assertSame($order->seller_id, $settlement->seller_id);
            $this->assertTrue($settlement->is_demo);
            $this->assertSame($payment->confirmed_at->timestamp + 86400, $settlement->scheduled_at->timestamp);
            $this->assertGreaterThanOrEqual($before->timestamp, $payment->confirmed_at->timestamp);
        }
        $this->assertSame(CartItem::STATUS_ORDERED, CartItem::query()->where('user_id', $buyer->id)->value('status'));
    }

    public function test_replaying_the_same_idempotency_key_returns_the_existing_payment_and_orders(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'IDEMPOTENT', 5);
        $this->cartItem($buyer, $listing, 10);
        $token = (string) Str::uuid();
        $checkout = app(CheckoutService::class);

        $first = $checkout->placeDemoCoffeePayment($buyer, $token);
        $replay = $checkout->placeDemoCoffeePayment($buyer, $token);

        $this->assertSame($first->id, $replay->id);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, $first->orders()->count());
        $this->assertSame(1, SellerSettlement::query()->count());
        $this->assertSame('190.00', $listing->fresh()->available_quantity);
    }

    public function test_failed_checkout_does_not_create_payment_orders_settlements_or_reservations(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'SHORT', 5, ['available_quantity' => 8, 'quantity' => 8]);
        $this->cartItem($buyer, $listing, 10);

        try {
            app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
            $this->fail('Checkout must reject stock that changed below the cart quantity.');
        } catch (ValidationException) {
            $this->assertSame(0, Payment::query()->count());
            $this->assertSame(0, \App\Models\Order::query()->count());
            $this->assertSame(0, SellerSettlement::query()->count());
            $this->assertSame('0.00', $listing->fresh()->reserved_quantity);
            $this->assertSame(CartItem::STATUS_ACTIVE, CartItem::query()->where('user_id', $buyer->id)->value('status'));
        }
    }

    public function test_checkout_rejects_different_currencies_without_partial_records(): void
    {
        $buyer = User::factory()->create();
        $sellerA = User::factory()->create();
        $sellerB = User::factory()->create();
        $this->cartItem($buyer, $this->listing($sellerA, 'USD', 5), 1);
        $this->cartItem($buyer, $this->listing($sellerB, 'UGX', 5, ['currency' => 'UGX']), 1);

        try {
            app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
            $this->fail('Mixed currencies must not be summed without an approved conversion rule.');
        } catch (ValidationException) {
            $this->assertSame(0, Payment::query()->count());
            $this->assertSame(0, \App\Models\Order::query()->count());
        }
    }

    public function test_demo_payment_uses_the_same_two_decimal_line_rounding_as_the_checkout_summary(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'ROUNDING', 5.01, ['minimum_order_quantity' => 0.01]);
        $this->cartItem($buyer, $listing, 0.33);

        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());

        $this->assertSame(1.65, (float) $payment->amount);
        $this->assertSame('1.6500', number_format((float) $payment->orders->first()->items->first()->subtotal, 4, '.', ''));
    }

    public function test_payment_endpoint_redirects_to_orders_and_payment_schema_has_no_card_fields(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'HTTP', 5);
        $this->cartItem($buyer, $listing, 2);
        $token = (string) Str::uuid();

        $this->actingAs($buyer)->post(route('checkout.placeOrder'), [
            'confirm_terms' => true,
            'idempotency_key' => $token,
        ])->assertRedirect(route('orders.index'));

        $payment = Payment::query()->firstOrFail();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'is_demo' => true, 'status' => 'confirmed']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('payments', 'card_number'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('payments', 'cvv'));
        $this->assertDatabaseHas('orders', ['payment_id' => $payment->id, 'seller_id' => $seller->id, 'payment_status' => 'confirmed']);
        $this->actingAs($buyer)->get(route('checkout.confirmation'))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('demo_payment_success.reference', $payment->reference);

        $this->actingAs($buyer)->post(route('checkout.placeOrder'), [
            'confirm_terms' => true,
            'idempotency_key' => $token,
        ])->assertRedirect(route('orders.index'));
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, \App\Models\Order::query()->count());
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('notifications')->where('user_id', $seller->id)->where('type', 'order.created')->where('source_id', $payment->orders->first()->id)->count());
    }

    public function test_orders_page_scopes_private_orders_and_settlements_to_parties(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $secondSeller = User::factory()->create();
        $unrelated = User::factory()->create();
        $this->cartItem($buyer, $this->listing($seller, 'PRIVATE', 5), 4);
        $this->cartItem($buyer, $this->listing($secondSeller, 'PRIVATE-2', 6), 3);
        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());

        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Order/OrderPage')
            ->has('orders', 2)
            ->where('orders.0.payment_reference', $payment->reference)
            ->where('orders.0.settlement.status', 'scheduled'));
        $this->actingAs($seller)->get(route('orders.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('orders', 1)
            ->where('orders.0.seller_id', $seller->id)
            ->where('orders.0.payment_reference', $payment->reference)
            ->where('orders.0.settlement.status', 'scheduled'));
        $this->actingAs($seller)->get(route('orders.show', $payment->orders->where('seller_id', $seller->id)->first()))->assertOk();
        $this->actingAs($unrelated)->get(route('orders.show', $payment->orders->where('seller_id', $seller->id)->first()))->assertForbidden();
        $this->actingAs($unrelated)->get(route('orders.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('orders', []));
    }

    public function test_due_processing_waits_until_the_exact_deadline_and_is_idempotent(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $this->cartItem($buyer, $this->listing($seller, 'SETTLE', 5), 1);
        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
        $settlement = $payment->settlements->first();

        $this->actingAs($buyer)->get(route('admin.demo-settlements.index'))->assertForbidden();
        $this->actingAs($buyer)->post(route('admin.demo-settlements.simulate'), ['confirm_demo_only' => true])->assertForbidden();
        $service = app(\App\Services\DemoSettlementService::class);
        $scheduledAt = $settlement->scheduled_at;

        $this->travelTo($scheduledAt->copy()->subSecond());
        $this->assertSame(0, $service->processDue());
        $this->assertSame('scheduled', $settlement->fresh()->status);

        $this->travelTo($scheduledAt);
        $this->assertSame(1, $service->processDue());
        $this->assertSame(0, $service->processDue());
        $this->assertSame('completed', $settlement->fresh()->status);
        $this->assertNotNull($settlement->fresh()->settled_at);
    }

    public function test_admin_action_processes_only_settlements_due_at_server_time(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->cartItem($buyer, $this->listing($seller, 'ADMIN', 5), 1);
        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
        $settlement = $payment->settlements->first();
        $scheduledAt = $settlement->scheduled_at;

        $this->actingAs($admin)->get(route('admin.demo-settlements.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Admin/DemoSettlements/Index'));
        $this->actingAs($admin)->post(route('admin.demo-settlements.simulate'), ['confirm_demo_only' => true])->assertRedirect();
        $this->assertSame('scheduled', $settlement->fresh()->status);
        $this->assertNull($settlement->fresh()->settled_at);

        $this->travelTo($scheduledAt);
        $this->actingAs($admin)->post(route('admin.demo-settlements.simulate'), ['confirm_demo_only' => true])->assertRedirect();
        $this->assertSame('completed', $settlement->fresh()->status);
        $this->assertNotNull($settlement->fresh()->settled_at);
        $this->assertTrue($settlement->fresh()->is_demo);
    }

    public function test_completed_settlement_prevents_order_cancellation_and_stock_changes(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'SETTLED-CANCEL', 5);
        $this->cartItem($buyer, $listing, 10);
        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
        $order = $payment->orders->first();
        $settlement = $payment->settlements->first();
        $settlement->update(['status' => 'completed', 'settled_at' => now()]);

        try {
            app(CheckoutService::class)->cancelCoffeeOrder($order);
            $this->fail('An order with completed seller settlement must not be cancelled.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('settlement has already completed', $exception->getMessage());
        }

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('completed', $settlement->fresh()->status);
        $this->assertSame('190.00', $listing->fresh()->available_quantity);
        $this->assertSame('10.00', $listing->fresh()->reserved_quantity);
    }

    public function test_cancellation_locks_settlement_before_order_and_releases_reservation_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $listing = $this->listing($seller, 'CANCEL-LOCK-ORDER', 5);
        $this->cartItem($buyer, $listing, 10);
        $payment = app(CheckoutService::class)->placeDemoCoffeePayment($buyer, (string) Str::uuid());
        $order = $payment->orders->first();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $cancelled = app(CheckoutService::class)->cancelCoffeeOrder($order);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $settlementLockIndex = null;
        $orderLockIndex = null;
        foreach ($queries as $index => $query) {
            $sql = strtolower($query['query']);
            if ($settlementLockIndex === null && str_contains($sql, 'from "seller_settlements"')) {
                $settlementLockIndex = $index;
            }
            if ($orderLockIndex === null && str_contains($sql, 'from "orders"')) {
                $orderLockIndex = $index;
            }
        }

        $this->assertNotNull($settlementLockIndex, 'Cancellation should lock the settlement row.');
        $this->assertNotNull($orderLockIndex, 'Cancellation should lock the order row.');
        $this->assertLessThan($orderLockIndex, $settlementLockIndex, 'Cancellation must lock settlement before order.');
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('failed', $cancelled->sellerSettlement->status);
        $this->assertSame('200.00', $listing->fresh()->available_quantity);
        $this->assertSame('0.00', $listing->fresh()->reserved_quantity);
        $this->assertSame(0, app(\App\Services\DemoSettlementService::class)->processDue());
        $this->assertSame('failed', $cancelled->sellerSettlement->fresh()->status);
    }

    private function listing(User $seller, string $suffix, float $price, array $overrides = []): Market
    {
        $lot = Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'DEMO-'.strtoupper($suffix).'-'.Str::upper(Str::random(5)),
            'process' => 'Natural',
            'grade' => 'AA',
            'variety' => 'Robusta',
            'quantity_bags' => 20,
            'bag_weight_kg' => 10,
            'net_weight_kg' => 200,
            'status' => 'listing_ready',
        ]);

        return Market::query()->create(array_merge([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Demo '.$suffix.' coffee',
            'quantity' => 200,
            'available_quantity' => 200,
            'reserved_quantity' => 0,
            'minimum_order_quantity' => 1,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => $price,
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta'],
        ], $overrides));
    }

    private function cartItem(User $buyer, Market $listing, float $quantity): CartItem
    {
        return CartItem::query()->create([
            'user_id' => $buyer->id,
            'cartable_id' => $listing->id,
            'cartable_type' => Market::class,
            'physical_lot_id' => $listing->lot_id,
            'quantity' => $quantity,
            'unit_price' => $listing->price_per_unit,
            'status' => CartItem::STATUS_ACTIVE,
            'listing_snapshot' => ['seller_id' => $listing->user_id],
            'unit' => 'kg',
            'currency' => $listing->currency,
        ]);
    }
}
