<?php

namespace Tests\Feature;

use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestQuote;
use App\Models\LotRequestQuoteVersion;
use App\Models\Market;
use App\Models\Order;
use App\Models\OrderShipmentEvent;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseAgreementSignature;
use App\Models\User;
use App\Services\CoffeeExchangeTradeService;
use App\Services\LotRequestActivityService;
use App\Services\PurchaseAgreementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Http\Middleware\EnsureProfileIsComplete;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class CoffeeExchangeTradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_agreement_signing_creates_one_trade_only_after_both_parties_sign(): void
    {
        Storage::fake('local');
        $context = $this->makeContext(unsigned: true);
        $activity = Mockery::mock(LotRequestActivityService::class);
        $activity->shouldReceive('record')->twice()->andReturn(new LotRequestActivity());
        $agreementService = new PurchaseAgreementService(
            $activity,
            app(CoffeeExchangeTradeService::class),
        );

        $agreementService->sign($context['agreement'], $context['buyer'], 'buyer', $this->signature($context['buyer']));
        self::assertSame(0, Order::query()->count());
        self::assertSame('awaiting_seller_signature', $context['agreement']->fresh()->status);
        try {
            app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']->fresh());
            self::fail('An agreement with only one signature must not create a trade.');
        } catch (ValidationException) {
            self::assertSame('10.00', $context['market']->fresh()->available_quantity);
            self::assertSame('0.00', $context['market']->fresh()->reserved_quantity);
        }

        $agreementService->sign($context['agreement']->fresh(), $context['seller'], 'seller', $this->signature($context['seller']));

        self::assertSame(1, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
        $trade = Order::query()->where('purchase_agreement_id', $context['agreement']->id)->firstOrFail();
        self::assertSame('coffee_exchange_trade', $trade->type);
        self::assertSame($context['market']->id, $trade->market_id);
        self::assertSame($context['request']->id, $trade->lot_request_id);
        self::assertSame($trade->order_number, \App\Http\Resources\OrderResource::make($trade)->resolve()['order_reference']);
        self::assertDatabaseHas('order_items', [
            'order_id' => $trade->id,
            'market_id' => $context['market']->id,
            'lot_id' => $context['market']->lot_id,
            'quantity' => '4.00',
            'unit' => 'kg',
            'unit_price' => '1.2345',
            'subtotal' => '4.9380',
        ]);
        self::assertSame('4.00', $trade->quantity);
        self::assertSame('1.2345', $trade->unit_price);
        self::assertSame('4.9380', $trade->total_amount);
        self::assertSame('6.00', $context['market']->fresh()->available_quantity);
        self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        try {
            $agreementService->sign($context['agreement']->fresh(), $context['seller'], 'seller', $this->signature($context['seller']));
            self::fail('A second signing request for the same party and version must be rejected.');
        } catch (ValidationException) {
            self::assertSame(1, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
            self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        }
    }

    public function test_withdrawing_an_offer_does_not_cancel_a_fully_signed_agreement(): void
    {
        $context = $this->makeContext();
        $context['market']->update(['status' => 'withdrawn']);

        $order = app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']);

        self::assertSame('coffee_exchange_trade', $order->type);
        self::assertSame($context['market']->id, $order->market_id);
        self::assertSame('6.00', $context['market']->fresh()->available_quantity);
        self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        self::assertSame(1, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
    }

    public function test_listing_reservations_are_idempotent_and_cannot_overbook_or_cross_listings(): void
    {
        $context = $this->makeContext();
        $trades = app(CoffeeExchangeTradeService::class);
        $firstTrade = $trades->activateSignedAgreement($context['agreement']);
        $duplicateCall = $trades->activateSignedAgreement($context['agreement']);

        self::assertSame($firstTrade->id, $duplicateCall->id);
        self::assertSame(1, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
        self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);

        $second = $this->makeContext(market: $context['market'], quantity: '7.00');
        try {
            $trades->activateSignedAgreement($second['agreement']);
            self::fail('A second buyer must not reserve quantity already reserved by the first trade.');
        } catch (ValidationException) {
            self::assertSame('6.00', $context['market']->fresh()->available_quantity);
            self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        }

        $duplicateListing = Market::query()->create([
            'lot_id' => $context['lot']->id,
            'user_id' => $context['seller']->id,
            'title' => 'Duplicate listing for same physical lot',
            'quantity' => '4.00',
            'available_quantity' => '4.00',
            'reserved_quantity' => '0.00',
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => '1.2345',
            'status' => 'live',
            'is_public' => true,
        ]);

        $third = $this->makeContext(market: $duplicateListing, quantity: '1.00');
        try {
            $trades->activateSignedAgreement($third['agreement']);
            self::fail('A trade must not reserve stock from an ambiguous duplicate listing for the same lot.');
        } catch (ValidationException) {
            self::assertSame('0.00', $duplicateListing->fresh()->reserved_quantity);
        }
    }

    public function test_unlinked_legacy_listing_cannot_be_activated_as_a_physical_lot_trade(): void
    {
        $context = $this->makeContext();
        $context['market']->forceFill(['lot_id' => null])->save();

        try {
            app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']);
            self::fail('A listing without a physical lot must not be activated as a Coffee Exchange trade.');
        } catch (ValidationException) {
            self::assertSame('10.00', $context['market']->fresh()->available_quantity);
            self::assertSame('0.00', $context['market']->fresh()->reserved_quantity);
            self::assertSame(0, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
        }
    }

    public function test_cancellation_releases_only_its_reservation_and_is_not_repeatable(): void
    {
        $otherTradeContext = $this->makeContext(quantity: '3.00');
        $trades = app(CoffeeExchangeTradeService::class);
        $otherTrade = $trades->activateSignedAgreement($otherTradeContext['agreement']);
        $context = $this->makeContext(market: $otherTradeContext['market'], quantity: '4.00');
        $order = $trades->activateSignedAgreement($context['agreement']);

        self::assertSame('3.00', $context['market']->fresh()->available_quantity);
        self::assertSame('7.00', $context['market']->fresh()->reserved_quantity);

        try {
            $trades->cancelTrade($order, User::factory()->create());
            self::fail('Only a buyer or seller in the trade may cancel it.');
        } catch (ValidationException) {
            self::assertSame('3.00', $context['market']->fresh()->available_quantity);
            self::assertSame('7.00', $context['market']->fresh()->reserved_quantity);
        }

        $cancelled = $trades->cancelTrade($order, $context['buyer']);
        self::assertSame('cancelled', $cancelled->status);
        self::assertNotNull($cancelled->stock_released_at);
        self::assertSame('7.00', $context['market']->fresh()->available_quantity);
        self::assertSame('3.00', $context['market']->fresh()->reserved_quantity);
        self::assertSame('confirmed', $otherTrade->fresh()->status);
        self::assertSame('3.00', $otherTrade->fresh()->quantity);

        try {
            $trades->cancelTrade($cancelled, $context['buyer']);
            self::fail('A cancelled trade must not release stock a second time.');
        } catch (ValidationException) {
            self::assertSame('7.00', $context['market']->fresh()->available_quantity);
            self::assertSame('3.00', $context['market']->fresh()->reserved_quantity);
        }
    }

    public function test_market_edits_cannot_reduce_quantity_below_reservations_and_adjust_free_stock_atomically(): void
    {
        $context = $this->makeContext(available: '7.00', reserved: '3.00');

        $this->actingAs($context['seller'])->patch(route('market.update', $context['market']), [
            'name' => 'Reduced listing',
            'price_per_kg' => '1.2345',
            'quantity' => '2.00',
        ])->assertSessionHasErrors('quantity');

        self::assertSame('10.00', $context['market']->fresh()->quantity);
        self::assertSame('7.00', $context['market']->fresh()->available_quantity);
        self::assertSame('3.00', $context['market']->fresh()->reserved_quantity);

        $this->actingAs($context['seller'])->patch(route('market.update', $context['market']), [
            'name' => 'Reduced listing',
            'price_per_kg' => '1.2345',
            'quantity' => '8.00',
        ])->assertSessionHasNoErrors();

        self::assertSame('8.00', $context['market']->fresh()->quantity);
        self::assertSame('5.00', $context['market']->fresh()->available_quantity);
        self::assertSame('3.00', $context['market']->fresh()->reserved_quantity);
    }

    public function test_delivery_closes_the_reservation_without_returning_sold_stock_to_availability(): void
    {
        $context = $this->makeContext();
        $trades = app(CoffeeExchangeTradeService::class);
        $order = $trades->activateSignedAgreement($context['agreement']);
        $order->update(['status' => 'processing']);
        $event = $trades->recordShipmentEvent($order, $context['seller'], [
            'status' => 'dispatched',
            'tracking_number' => 'CEX-TRACK-1',
            'notes' => 'Shipment handed to the carrier.',
        ]);
        $order->update(['status' => 'shipped']);

        try {
            $trades->completeDelivery($order->fresh(), $context['seller']);
            self::fail('Only the buyer may confirm delivery.');
        } catch (ValidationException) {
            self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        }

        $delivered = $trades->completeDelivery($order->fresh(), $context['buyer']);
        self::assertSame('delivered', $delivered->status);
        self::assertNotNull($delivered->stock_released_at);
        self::assertSame('6.00', $context['market']->fresh()->available_quantity);
        self::assertSame('0.00', $context['market']->fresh()->reserved_quantity);
        self::assertSame($context['buyer']->id, OrderShipmentEvent::query()->where('order_id', $order->id)->where('status', 'delivered')->value('reported_by_user_id'));

        try {
            $trades->completeDelivery($delivered, $context['buyer']);
            self::fail('A delivered trade must not release stock a second time.');
        } catch (ValidationException) {
            self::assertSame('6.00', $context['market']->fresh()->available_quantity);
        }

        self::assertSame($context['seller']->id, $event->reported_by_user_id);
        self::assertNotNull($event->event_at);
        self::assertSame('Shipment handed to the carrier.', $event->notes);
    }

    public function test_shipment_milestones_require_dispatch_description_and_forward_order(): void
    {
        $context = $this->makeContext();
        $trades = app(CoffeeExchangeTradeService::class);
        $order = $trades->activateSignedAgreement($context['agreement']);
        $order->update(['status' => 'processing']);

        $dispatch = $trades->recordShipmentEvent($order, $context['seller'], [
            'status' => 'dispatched',
            'tracking_number' => 'CEX-TRACK-2',
            'notes' => 'Shipment handed to the carrier.',
        ]);
        self::assertSame($context['seller']->id, $dispatch->reported_by_user_id);
        self::assertNotNull($dispatch->event_at);

        $trades->recordShipmentEvent($order, $context['seller'], [
            'status' => 'in_transit',
            'notes' => 'Shipment left the origin depot.',
        ]);
        try {
            $trades->recordShipmentEvent($order, $context['seller'], [
                'status' => 'dispatched',
                'tracking_number' => 'CEX-TRACK-2',
                'notes' => 'Duplicate dispatch.',
            ]);
            self::fail('Shipment milestones must not move backwards.');
        } catch (ValidationException) {
            self::assertSame(2, OrderShipmentEvent::query()->where('order_id', $order->id)->count());
        }
    }

    public function test_buyer_can_open_the_private_trade_page(): void
    {
        $context = $this->makeContext();
        $order = app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']);
        $outsider = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($outsider)->get(route('exchange.trades.show', $order))->assertForbidden();
        $this->actingAs($admin)->get(route('exchange.trades.show', $order))->assertForbidden();
        $this->actingAs($context['buyer'])->get(route('exchange.trades.show', $order))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exchange/TradePage')
                ->where('trade.buyer.name', $context['buyer']->name)
                ->where('trade.seller.name', $context['seller']->name));
    }

    public function test_seller_can_open_the_private_trade_page(): void
    {
        $context = $this->makeContext();
        $order = app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']);

        $this->actingAs($context['seller'])->get(route('exchange.trades.show', $order))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exchange/TradePage')
                ->where('trade.buyer.name', $context['buyer']->name)
                ->where('trade.seller.name', $context['seller']->name));
    }

    public function test_coffee_exchange_inspection_history_and_shipping_activation_preserve_reservations(): void
    {
        $context = $this->makeContext();
        $trade = app(CoffeeExchangeTradeService::class)->activateSignedAgreement($context['agreement']);
        $admin = User::factory()->create(['role' => 'admin']);
        $outsider = User::factory()->create();
        $availableBefore = $context['market']->fresh()->available_quantity;
        $reservedBefore = $context['market']->fresh()->reserved_quantity;

        $this->actingAs($context['seller'])->post(route('orders.inspections.store', $trade))
            ->assertSessionHasNoErrors();
        $firstInspection = $trade->inspections()->firstOrFail();
        self::assertSame($trade->id, $firstInspection->order_id);
        self::assertSame($context['market']->id, $trade->fresh()->market_id);
        self::assertSame($context['lot']->id, $trade->fresh()->market->lot->id);
        self::assertSame($availableBefore, $context['market']->fresh()->available_quantity);
        self::assertSame($reservedBefore, $context['market']->fresh()->reserved_quantity);

        $this->actingAs($admin)->get(route('inspections.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Inspection/InspectionPage')->has('inspections', 1));

        $this->actingAs($context['buyer'])->post(route('orders.inspections.acknowledge', [$trade, $firstInspection]))
            ->assertSessionHasNoErrors();
        $this->actingAs($outsider)->post(route('orders.inspections.complete', [$trade, $firstInspection]), [
            'result' => 'failed',
            'findings' => 'Unauthorized inspection change.',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('orders.inspections.complete', [$trade, $firstInspection]), [
            'result' => 'failed',
            'findings' => 'Moisture exceeds the agreed maximum.',
        ])->assertSessionHasNoErrors();
        self::assertSame('inspection', $trade->fresh()->status);
        self::assertSame('failed', $firstInspection->fresh()->status);
        self::assertSame('failed', $firstInspection->fresh()->result);
        self::assertSame('Moisture exceeds the agreed maximum.', $firstInspection->fresh()->findings);

        $this->actingAs($context['seller'])->post(route('orders.inspections.store', $trade->fresh()))
            ->assertSessionHasNoErrors();
        $secondInspection = $trade->inspections()->latest('id')->firstOrFail();
        $this->actingAs($context['buyer'])->post(route('orders.inspections.acknowledge', [$trade, $secondInspection]))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('orders.inspections.complete', [$trade, $secondInspection]), [
            'result' => 'passed',
            'findings' => 'Moisture and visual quality meet the agreed specification.',
        ])->assertSessionHasNoErrors();

        self::assertSame('processing', $trade->fresh()->status);
        self::assertSame(2, $trade->inspections()->count());
        self::assertSame('failed', $firstInspection->fresh()->result);
        self::assertSame('Moisture exceeds the agreed maximum.', $firstInspection->fresh()->findings);
        self::assertSame($availableBefore, $context['market']->fresh()->available_quantity);
        self::assertSame($reservedBefore, $context['market']->fresh()->reserved_quantity);

        $this->actingAs($context['seller'])->post(route('exchange.trades.shipment-events.store', $trade), [
            'status' => 'dispatched',
            'tracking_number' => 'CEX-INSPECTION-TRACK',
            'notes' => 'Coffee dispatched after a passed inspection.',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('orders.update', $trade), ['status' => 'shipped'])
            ->assertSessionHasNoErrors();

        self::assertSame('shipped', $trade->fresh()->status);
        self::assertSame($availableBefore, $context['market']->fresh()->available_quantity);
        self::assertSame($reservedBefore, $context['market']->fresh()->reserved_quantity);
        $this->actingAs($context['buyer'])->get(route('exchange.trades.show', $trade))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('trade.inspection_history.0.findings', 'Moisture and visual quality meet the agreed specification.')
                ->where('trade.inspection_history.1.findings', 'Moisture exceeds the agreed maximum.'));
    }

    public function test_concurrent_buyers_cannot_reserve_the_same_listing_quantity(): void
    {
        $this->requireMysqlConcurrencySupport();
        $first = $this->makeContext(quantity: '6.00');
        $second = $this->makeContext(market: $first['market'], quantity: '6.00');
        $contexts = [$first, $second];

        $this->commitFixtureTransaction();
        try {
            $results = $this->runConcurrentActivations([$first['agreement']->id, $second['agreement']->id]);
            self::assertSame(1, count(array_filter($results, fn (string $result): bool => str_starts_with($result, 'OK:'))));
            self::assertSame(1, count(array_filter($results, fn (string $result): bool => $result === 'REJECTED')));
            self::assertSame(1, Order::query()->whereIn('purchase_agreement_id', [$first['agreement']->id, $second['agreement']->id])->count());
            self::assertSame('4.00', $first['market']->fresh()->available_quantity);
            self::assertSame('6.00', $first['market']->fresh()->reserved_quantity);
        } finally {
            $this->cleanupCommittedContexts($contexts);
        }
    }

    public function test_concurrent_activation_of_one_agreement_creates_one_order_and_one_reservation(): void
    {
        $this->requireMysqlConcurrencySupport();
        $context = $this->makeContext(quantity: '4.00');

        $this->commitFixtureTransaction();
        try {
            $results = $this->runConcurrentActivations([$context['agreement']->id, $context['agreement']->id]);
            self::assertCount(2, array_filter($results, fn (string $result): bool => str_starts_with($result, 'OK:')));
            self::assertSame(1, count(array_unique(array_map(fn (string $result): string => substr($result, 3), $results))));
            self::assertSame(1, Order::query()->where('purchase_agreement_id', $context['agreement']->id)->count());
            self::assertSame('6.00', $context['market']->fresh()->available_quantity);
            self::assertSame('4.00', $context['market']->fresh()->reserved_quantity);
        } finally {
            $this->cleanupCommittedContexts([$context]);
        }
    }

    private function requireMysqlConcurrencySupport(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql'
            || ! function_exists('pcntl_fork')
            || ! function_exists('stream_socket_pair')) {
            self::markTestSkipped('Coffee Exchange concurrency verification requires MySQL and PCNTL process support.');
        }
    }

    private function commitFixtureTransaction(): void
    {
        while (DB::connection()->transactionLevel() > 0) {
            DB::commit();
        }
        DB::disconnect();
    }

    /** @param list<int> $agreementIds @return list<string> */
    private function runConcurrentActivations(array $agreementIds): array
    {
        $workers = [];
        foreach ($agreementIds as $agreementId) {
            [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $pid = pcntl_fork();
            if ($pid === -1) {
                self::fail('Unable to fork an independent MySQL worker.');
            }
            if ($pid === 0) {
                fclose($parent);
                fread($child, 1);
                DB::purge();
                try {
                    $agreement = PurchaseAgreement::query()->findOrFail($agreementId);
                    $order = app(CoffeeExchangeTradeService::class)->activateSignedAgreement($agreement);
                    fwrite($child, 'OK:'.$order->id);
                } catch (ValidationException) {
                    fwrite($child, 'REJECTED');
                } catch (\Throwable $exception) {
                    fwrite($child, 'ERROR:'.$exception::class);
                }
                fclose($child);
                exit(0);
            }
            fclose($child);
            $workers[] = ['pid' => $pid, 'socket' => $parent];
        }

        foreach ($workers as $worker) {
            fwrite($worker['socket'], 'G');
        }
        $results = [];
        foreach ($workers as $worker) {
            $results[] = stream_get_contents($worker['socket']);
            fclose($worker['socket']);
            pcntl_waitpid($worker['pid'], $status);
        }

        DB::purge();

        return $results;
    }

    /** @param list<array<string, mixed>> $contexts */
    private function cleanupCommittedContexts(array $contexts): void
    {
        DB::purge();
        $agreements = collect($contexts)->pluck('agreement.id')->all();
        $requests = collect($contexts)->pluck('request.id')->all();
        $quotes = collect($contexts)->pluck('quote.id')->all();
        $markets = collect($contexts)->pluck('market.id')->unique()->all();
        $lots = collect($contexts)->pluck('lot.id')->unique()->all();
        $users = collect($contexts)->flatMap(fn (array $context): array => [$context['buyer']->id, $context['seller']->id])->unique()->all();

        DB::table('order_shipment_events')->whereIn('order_id', function ($query) use ($agreements): void {
            $query->select('id')->from('orders')->whereIn('purchase_agreement_id', $agreements);
        })->delete();
        DB::table('orders')->whereIn('purchase_agreement_id', $agreements)->delete();
        DB::table('purchase_agreement_signatures')->whereIn('purchase_agreement_id', $agreements)->delete();
        DB::table('purchase_agreements')->whereIn('id', $agreements)->delete();
        DB::table('lot_request_quote_versions')->whereIn('lot_request_quote_id', $quotes)->delete();
        DB::table('lot_request_quotes')->whereIn('id', $quotes)->delete();
        if (Schema::hasTable('lot_request_activities')) {
            DB::table('lot_request_activities')->whereIn('lot_request_id', $requests)->delete();
        }
        DB::table('lot_requests')->whereIn('id', $requests)->delete();
        DB::table('markets')->whereIn('id', $markets)->delete();
        DB::table('lots')->whereIn('id', $lots)->delete();
        DB::table('users')->whereIn('id', $users)->delete();
    }

    /** @return array{buyer: User, seller: User, lot: Lot, market: Market, request: LotRequest, quote: LotRequestQuote, quoteVersion: LotRequestQuoteVersion, agreement: PurchaseAgreement} */
    private function makeContext(?Market $market = null, string $quantity = '4.00', string $available = '10.00', string $reserved = '0.00', bool $unsigned = false): array
    {
        $buyer = User::factory()->create();
        $seller = $market?->user ?? User::factory()->create();
        $lot = $market?->lot ?? Lot::query()->create([
            'user_id' => $seller->id,
            'lot_number' => 'LOT-'.fake()->unique()->numerify('#######'),
            'variety' => 'Robusta',
            'process' => 'Natural',
            'grade' => 'Screen 18',
            'quantity_bags' => 100,
            'bag_weight_kg' => '1.00',
            'net_weight_kg' => '100.00',
            'status' => 'active',
        ]);
        $market ??= Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $seller->id,
            'title' => 'Uganda Robusta lot',
            'quantity' => '10.00',
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => '1.2345',
            'status' => 'live',
            'is_public' => true,
            'metadata' => ['type' => 'Robusta'],
        ]);

        $request = LotRequest::query()->create([
            'user_id' => $buyer->id,
            'created_by_user_id' => $buyer->id,
            'market_id' => $market->id,
            'request_number' => 'BRQ-'.fake()->unique()->numerify('########'),
            'submission_token' => fake()->uuid(),
            'crop_type' => 'Robusta',
            'quantity' => $quantity,
            'unit' => 'kg',
            'status' => 'pending_signatures',
            'published_at' => now(),
        ]);
        $quote = LotRequestQuote::query()->create([
            'lot_request_id' => $request->id,
            'market_id' => $market->id,
            'seller_user_id' => $seller->id,
            'submitted_by_user_id' => $seller->id,
            'quantity' => $quantity,
            'unit' => 'kg',
            'unit_price' => '1.2345',
            'total_value' => $this->totalValue($quantity),
            'currency' => 'USD',
            'current_version' => 1,
            'status' => 'terms_agreed',
        ]);
        $quoteData = [
            'quantity' => $quote->quantity,
            'unit' => $quote->unit,
            'unit_price' => $quote->unit_price,
            'total_value' => $quote->total_value,
            'currency' => $quote->currency,
        ];
        $quoteVersion = LotRequestQuoteVersion::query()->create([
            'lot_request_quote_id' => $quote->id,
            'version' => 1,
            'submitted_by_user_id' => $seller->id,
            'quote_data' => $quoteData,
            'status' => 'terms_agreed',
            'submitted_at' => now(),
        ]);
        $agreementData = [
            'buyer' => ['user_id' => $buyer->id, 'name' => $buyer->name],
            'seller' => ['user_id' => $seller->id, 'name' => $seller->name],
            'coffee' => ['crop_type' => 'Robusta', 'variety' => 'Robusta', 'grade' => 'Screen 18'],
            'commercial' => [
                'quantity' => $quantity,
                'unit' => 'kg',
                'unit_price' => '1.2345',
                'total_value' => $this->totalValue($quantity),
                'currency' => 'USD',
                'payment_terms' => 'advance',
            ],
            'terms' => [
                'buyer_responsibilities' => 'Arrange payment.',
                'seller_responsibilities' => 'Prepare the coffee.',
                'compliance_requirements' => 'Provide origin documents.',
                'governing_law' => 'Uganda.',
                'dispute_resolution' => 'Good faith negotiation.',
            ],
        ];
        $agreement = PurchaseAgreement::query()->create([
            'lot_request_id' => $request->id,
            'lot_request_quote_id' => $quote->id,
            'lot_request_quote_version_id' => $quoteVersion->id,
            'agreement_reference' => 'PA-'.fake()->unique()->numerify('########'),
            'version' => 1,
            'status' => $unsigned ? 'awaiting_buyer_signature' : 'fully_signed',
            'agreement_data' => $agreementData,
            'agreement_document_path' => 'purchase-agreements/draft.html',
            'agreement_hash' => hash('sha256', 'agreement document'),
            'signed_document_path' => 'purchase-agreements/signed.html',
            'signed_document_hash' => hash('sha256', 'signed agreement'),
            'generated_by_user_id' => $seller->id,
            'generated_at' => now(),
            'fully_signed_at' => $unsigned ? null : now(),
        ]);
        if ($unsigned) {
            Storage::disk('local')->put('purchase-agreements/draft.html', 'agreement document');
        } else {
            foreach ([['buyer', $buyer], ['seller', $seller]] as [$role, $signer]) {
                PurchaseAgreementSignature::query()->create([
                'purchase_agreement_id' => $agreement->id,
                'signer_user_id' => $signer->id,
                'party_role' => $role,
                'signer_name' => $signer->name,
                'signature_representation' => $signer->name,
                'consent_to_sign' => true,
                'agreement_hash' => $agreement->agreement_hash,
                'audit_metadata' => [],
                'signed_at' => now(),
                ]);
            }
        }

        return compact('buyer', 'seller', 'lot', 'market', 'request', 'quote', 'quoteVersion', 'agreement');
    }

    /** @return array{signer_name: string, signer_title: string, signature_representation: string, consent_to_sign: bool} */
    private function signature(User $user): array
    {
        return [
            'signer_name' => $user->name,
            'signer_title' => '',
            'signature_representation' => $user->name,
            'consent_to_sign' => true,
        ];
    }

    private function totalValue(string $quantity): string
    {
        $quantityHundredths = \App\Support\WeightMath::toHundredths($quantity);
        $scaledValue = intdiv(($quantityHundredths * 12345) + 50, 100);

        return intdiv($scaledValue, 10000).'.'.str_pad((string) ($scaledValue % 10000), 4, '0', STR_PAD_LEFT);
    }
}
