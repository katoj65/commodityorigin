<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Inventory;
use App\Models\Lot;
use App\Models\Market;
use App\Models\Order;
use App\Models\User;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Services\AuctionManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CoffeeAuctionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureProfileIsComplete::class);
    }

    public function test_auction_creation_records_the_auction_poster_as_seller(): void
    {
        $this->seed([
            \Database\Seeders\CurrencySeeder::class,
            \Database\Seeders\RelationshipOwnerMetadataSeeder::class,
        ]);
        [$admin, $owner, , $lot] = $this->context();

        $response = $this->actingAs($admin)->post(route('auction.manage.store'), array_replace(
            $this->auctionData($lot),
            [
                'seller_user_id' => 999999,
                'authorization_reference' => 'legacy field should be ignored',
                'authorization_document' => 'legacy field should be ignored',
                'authorization_expires_at' => 'not-a-date',
            ],
        ));

        $auction = Auction::query()->where('lot_id', $lot->id)->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('auction.manage.show', $auction));
        self::assertSame((int) $admin->id, (int) $auction->seller_user_id);
        self::assertSame((int) $admin->id, (int) $auction->user_id);
        self::assertDatabaseHas('auction_authorizations', [
            'auction_id' => $auction->id,
            'owner_user_id' => $owner->id,
            'relationship' => 'Authorized agent',
            'authorization_type' => 'Proof of ownership',
        ]);
        self::assertFalse(Schema::hasColumn('auction_authorizations', 'seller_user_id'));
        self::assertFalse(Schema::hasColumn('auction_authorizations', 'authorization_reference'));
        self::assertFalse(Schema::hasColumn('auction_authorizations', 'document_path'));
        self::assertFalse(Schema::hasColumn('auction_authorizations', 'authorization_expires_at'));
    }

    public function test_auction_creation_allows_no_selected_buyers_until_participants_are_added(): void
    {
        $this->seed([
            \Database\Seeders\CurrencySeeder::class,
            \Database\Seeders\RelationshipOwnerMetadataSeeder::class,
        ]);
        [$admin, , , $lot] = $this->context();

        $response = $this->actingAs($admin)->post(route('auction.manage.store'), array_replace(
            $this->auctionData($lot),
            ['eligibility_type' => 'invitation_only', 'buyer_ids' => []],
        ));

        $auction = Auction::query()->where('lot_id', $lot->id)->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('auction.manage.show', $auction));
        self::assertSame('invitation_only', $auction->eligibility_type);
        self::assertSame(0, $auction->participants()->count());
    }

    public function test_verified_auction_publication_reserves_existing_physical_lot_quantity(): void
    {
        [$admin, $owner, $buyer, $lot] = $this->context();
        $auction = app(AuctionManagementService::class)->create($this->auctionData($lot), $admin);

        self::assertSame('pending_verification', $auction->status);
        self::assertSame(0, Market::query()->count());

        $service = app(AuctionManagementService::class);
        $service->verify($auction, $admin, 'verified', 'Owner identity and mandate checked.');
        $published = $service->publish($auction->fresh(), $admin);

        self::assertSame('scheduled', $published->status);
        self::assertSame($lot->id, $published->market->lot_id);
        self::assertFalse($published->market->is_public);
        self::assertSame('96.00', $published->market->available_quantity);
        self::assertSame('4.00', $published->market->reserved_quantity);
        self::assertSame('100.00', $lot->fresh()->net_weight_kg);

        $migration = require database_path('migrations/2026_12_17_100000_extend_auctions_for_inventory_trading.php');
        try {
            $migration->down();
            self::fail('Rollback must refuse to discard active auction history.');
        } catch (\RuntimeException) {
            self::assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('auctions', 'auction_reference'));
            self::assertSame($published->auction_reference, $published->fresh()->auction_reference);
            self::assertDatabaseHas('auction_events', ['auction_id' => $published->id, 'event' => 'published']);
        }
    }

    public function test_empty_auction_migration_can_roll_back_and_be_reapplied(): void
    {
        $migration = require database_path('migrations/2026_12_17_100000_extend_auctions_for_inventory_trading.php');

        $migration->down();

        self::assertTrue(\Illuminate\Support\Facades\Schema::hasTable('auctions'));
        self::assertTrue(\Illuminate\Support\Facades\Schema::hasTable('bids'));
        self::assertTrue(\Illuminate\Support\Facades\Schema::hasTable('orders'));
        self::assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('orders', 'auction_id'));
        self::assertFalse(\Illuminate\Support\Facades\Schema::hasTable('auction_events'));

        $migration->up();

        self::assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('orders', 'auction_id'));
        self::assertTrue(\Illuminate\Support\Facades\Schema::hasTable('auction_events'));
    }

    public function test_auction_cannot_publish_without_verified_authorization_and_cancel_releases_once(): void
    {
        [$admin, $owner, , $lot] = $this->context();
        $service = app(AuctionManagementService::class);
        $auction = $service->create($this->auctionData($lot), $admin);

        try {
            $service->publish($auction, $admin);
            self::fail('An unverified authorization must not publish.');
        } catch (ValidationException) {
            self::assertSame(0, Market::query()->count());
        }

        $service->verify($auction, $admin, 'verified', 'Verified.');
        $auction = $service->publish($auction->fresh(), $admin);
        $market = $auction->market;
        $service->cancel($auction, $admin, 'Auction schedule changed.');

        self::assertSame('100.00', $market->fresh()->available_quantity);
        self::assertSame('0.00', $market->fresh()->reserved_quantity);
        self::assertNotNull($auction->fresh()->reservation_released_at);

        try {
            $service->cancel($auction->fresh(), $admin, 'Repeated cancellation.');
            self::fail('A cancelled auction cannot be cancelled twice.');
        } catch (ValidationException) {
            self::assertSame('100.00', $market->fresh()->available_quantity);
            self::assertSame('0.00', $market->fresh()->reserved_quantity);
        }
    }

    public function test_existing_market_reservations_reduce_the_auctionable_quantity(): void
    {
        [$admin, $owner, , $lot] = $this->context();
        $market = Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $owner->id,
            'title' => 'Existing Robusta listing',
            'quantity' => '10.00',
            'available_quantity' => '6.00',
            'reserved_quantity' => '4.00',
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => '2.00',
            'status' => 'live',
            'is_public' => true,
        ]);
        $service = app(AuctionManagementService::class);

        try {
            $service->create($this->auctionData($lot, ['quantity' => '7.00']), $admin);
            self::fail('The auction must not consume already committed market quantity.');
        } catch (ValidationException) {
            self::assertSame('6.00', $market->fresh()->available_quantity);
            self::assertSame('4.00', $market->fresh()->reserved_quantity);
        }

        $auction = $service->create($this->auctionData($lot, ['quantity' => '6.00']), $admin);
        $service->verify($auction, $admin, 'verified', 'Verified.');
        $service->publish($auction->fresh(), $admin);

        self::assertSame('0.00', $market->fresh()->available_quantity);
        self::assertSame('10.00', $market->fresh()->reserved_quantity);
    }

    public function test_bidding_is_incremented_idempotent_and_award_creates_one_existing_order(): void
    {
        [$admin, $owner, $buyer, $lot] = $this->context();
        $service = app(AuctionManagementService::class);
        $auction = $service->create($this->auctionData($lot), $admin);
        $service->verify($auction, $admin, 'verified', 'Verified.');
        $auction = $service->publish($auction->fresh(), $admin);
        $auction->forceFill(['opens_at' => now()->subSecond()])->save();
        $service->processSchedule();
        $auction->refresh();
        $key = (string) str()->uuid();

        $bid = $service->placeBid($auction, $buyer, ['bid_amount' => '3.00', 'idempotency_key' => $key]);
        $replayed = $service->placeBid($auction->fresh(), $buyer, ['bid_amount' => '3.00', 'idempotency_key' => $key]);
        self::assertSame($bid->id, $replayed->id);
        self::assertSame(1, $auction->bids()->count());
        self::assertSame('96.00', $auction->market->fresh()->available_quantity);
        self::assertSame('4.00', $auction->market->fresh()->reserved_quantity);

        try {
            $service->placeBid($auction->fresh(), User::factory()->create(['role' => 'buyer']), [
                'bid_amount' => '3.49', 'idempotency_key' => (string) str()->uuid(),
            ]);
            self::fail('A later bid must meet the configured bid increment.');
        } catch (ValidationException) {
            self::assertSame(1, $auction->bids()->count());
        }

        try {
            $service->placeBid($auction->fresh(), User::factory()->create(['role' => 'seller']), [
                'bid_amount' => '4.00', 'idempotency_key' => (string) str()->uuid(),
            ]);
            self::fail('A non-buyer cannot bid.');
        } catch (ValidationException) {
            self::assertSame(1, $auction->bids()->count());
        }

        $auction->forceFill(['closes_at' => now()->subSecond()])->save();
        $service->processSchedule();
        self::assertSame('closed', $auction->fresh()->status);
        try {
            $service->placeBid($auction->fresh(), User::factory()->create(['role' => 'buyer']), [
                'bid_amount' => '4.00', 'idempotency_key' => (string) str()->uuid(),
            ]);
            self::fail('A bid submitted after auction close must be rejected.');
        } catch (ValidationException) {
            self::assertSame('4.00', $auction->market->fresh()->reserved_quantity);
        }
        $service->processSchedule();
        self::assertSame('pending_award', $auction->fresh()->status);

        $order = $service->award($auction->fresh(), $admin);
        $again = $service->award($auction->fresh(), $admin);
        self::assertSame($order->id, $again->id);
        self::assertSame(1, Order::query()->where('auction_id', $auction->id)->count());
        self::assertSame($buyer->id, $order->buyer_id);
        self::assertSame($admin->id, $order->seller_id);
        self::assertSame('4.00', $order->quantity);
        self::assertSame('3.0000', $order->unit_price);
        self::assertSame('awarded', $auction->fresh()->status);
        self::assertSame('4.00', $auction->market->fresh()->reserved_quantity);
        self::assertDatabaseHas('auction_events', ['auction_id' => $auction->id, 'event' => 'awarded']);
        $this->actingAs($buyer)->get(route('exchange.trades.show', $order))
            ->assertOk()->assertInertia(fn ($page) => $page->component('Exchange/TradePage')
                ->where('trade.auction.reference', $auction->auction_reference)
                ->where('trade.agreement', null));
    }

    public function test_cancelling_an_awarded_auction_trade_releases_its_commitment(): void
    {
        [$admin, , $buyer, $lot] = $this->context();
        $service = app(AuctionManagementService::class);
        $auction = $service->create($this->auctionData($lot), $admin);
        $service->verify($auction, $admin, 'verified', 'Verified.');
        $auction = $service->publish($auction->fresh(), $admin);
        $auction->forceFill(['opens_at' => now()->subSecond()])->save();
        $service->processSchedule();
        $service->placeBid($auction->fresh(), $buyer, [
            'bid_amount' => '3.00', 'idempotency_key' => (string) str()->uuid(),
        ]);
        $auction->forceFill(['closes_at' => now()->subSecond()])->save();
        $service->processSchedule();
        $service->processSchedule();
        $order = $service->award($auction->fresh(), $admin);

        app(\App\Services\CoffeeExchangeTradeService::class)->cancelTrade($order, $buyer);

        self::assertSame('cancelled', $order->fresh()->status);
        self::assertSame('cancelled', $auction->fresh()->status);
        self::assertSame('100.00', $auction->market->fresh()->available_quantity);
        self::assertSame('0.00', $auction->market->fresh()->reserved_quantity);
        self::assertDatabaseHas('auction_events', ['auction_id' => $auction->id, 'event' => 'trade_cancelled']);
    }

    public function test_invitation_only_auction_is_not_discoverable_or_openable_by_another_buyer(): void
    {
        [$admin, , $buyer, $lot] = $this->context();
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $service = app(AuctionManagementService::class);
        $auction = $service->create($this->auctionData($lot, [
            'eligibility_type' => 'invitation_only', 'buyer_ids' => [$buyer->id],
        ]), $admin);
        self::assertDatabaseHas('auction_participants', ['auction_id' => $auction->id, 'user_id' => $buyer->id]);
        $service->verify($auction, $admin, 'verified', 'Verified.');
        $auction = $service->publish($auction->fresh(), $admin);

        self::assertSame(0, $service->publicListings($otherBuyer)->total());

        $this->actingAs($otherBuyer)->get(route('auction.show', $auction))->assertNotFound();
        $this->actingAs($buyer)->get(route('auction.show', $auction))->assertOk();
    }

    public function test_scheduler_transitions_are_idempotent_and_closing_extensions_are_bounded(): void
    {
        [$admin, , $buyer, $lot] = $this->context();
        $service = app(AuctionManagementService::class);
        $auction = $service->create($this->auctionData($lot, [
            'extension_threshold_minutes' => 30,
            'extension_minutes' => 2,
            'max_extensions' => 1,
        ]), $admin);
        $service->verify($auction, $admin, 'verified', 'Verified.');
        $auction = $service->publish($auction->fresh(), $admin);

        $service->processSchedule();
        $service->processSchedule();
        self::assertSame('scheduled', $auction->fresh()->status);
        self::assertSame(0, $auction->events()->where('event', 'opened')->count());

        $auction->forceFill(['opens_at' => now()->subSecond(), 'closes_at' => now()->addMinutes(10)])->save();
        $service->processSchedule();
        $service->processSchedule();
        self::assertSame('live', $auction->fresh()->status);
        self::assertSame(1, $auction->events()->where('event', 'opened')->count());

        $initialClose = $auction->fresh()->closes_at;
        $service->placeBid($auction->fresh(), $buyer, [
            'bid_amount' => '3.00', 'idempotency_key' => (string) str()->uuid(),
        ]);
        $firstExtendedClose = $auction->fresh()->closes_at;
        self::assertTrue($firstExtendedClose->gt($initialClose));
        self::assertSame(1, $auction->events()->where('event', 'closing_extended')->count());

        $service->placeBid($auction->fresh(), $buyer, [
            'bid_amount' => '4.00', 'idempotency_key' => (string) str()->uuid(),
        ]);
        self::assertTrue($auction->fresh()->closes_at->equalTo($firstExtendedClose));
        self::assertSame(1, $auction->events()->where('event', 'closing_extended')->count());

        $auction->forceFill(['closes_at' => now()->subSecond()])->save();
        $service->processSchedule();
        self::assertSame('closed', $auction->fresh()->status);
        $service->processSchedule();
        $service->processSchedule();
        self::assertSame('pending_award', $auction->fresh()->status);
        self::assertSame(1, $auction->events()->where('event', 'closed')->count());
        self::assertSame(1, $auction->events()->where('event', 'pending_award')->count());
    }

    public function test_mysql_concurrent_publication_and_cancellation_never_oversell_or_release_twice(): void
    {
        $this->requireAuctionConcurrencySupport();
        [$admin, $owner, , $lot] = $this->context();
        $market = $this->market($lot, $owner, '10.00');
        $service = app(AuctionManagementService::class);
        $auctionOne = $service->create($this->auctionData($lot, ['quantity' => '7.00']), $admin);
        $auctionTwo = $service->create($this->auctionData($lot, ['quantity' => '7.00']), $admin);
        $service->verify($auctionOne, $admin, 'verified', 'Verified.');
        $service->verify($auctionTwo, $admin, 'verified', 'Verified.');

        $this->commitAuctionFixtures();
        try {
            $published = $this->runConcurrentAuctionActions([
                ['action' => 'publish', 'auction_id' => $auctionOne->id, 'user_id' => $admin->id],
                ['action' => 'publish', 'auction_id' => $auctionTwo->id, 'user_id' => $admin->id],
            ]);
            self::assertSame(1, count(array_filter($published, fn (string $result): bool => str_starts_with($result, 'OK:'))));
            self::assertSame(1, count(array_filter($published, fn (string $result): bool => $result === 'REJECTED')));

            DB::purge();
            $freshMarket = Market::query()->findOrFail($market->id);
            self::assertSame('3.00', $freshMarket->available_quantity);
            self::assertSame('7.00', $freshMarket->reserved_quantity);
            self::assertSame(1000, (int) round(((float) $freshMarket->available_quantity + (float) $freshMarket->reserved_quantity) * 100));

            $publishedAuction = Auction::query()->where('status', 'scheduled')->firstOrFail();
            $cancelled = $this->runConcurrentAuctionActions([
                ['action' => 'cancel', 'auction_id' => $publishedAuction->id, 'user_id' => $admin->id],
                ['action' => 'cancel', 'auction_id' => $publishedAuction->id, 'user_id' => $admin->id],
            ]);
            self::assertSame(1, count(array_filter($cancelled, fn (string $result): bool => str_starts_with($result, 'OK:'))));
            self::assertSame(1, count(array_filter($cancelled, fn (string $result): bool => $result === 'REJECTED')));

            DB::purge();
            $freshMarket = Market::query()->findOrFail($market->id);
            self::assertSame('10.00', $freshMarket->available_quantity);
            self::assertSame('0.00', $freshMarket->reserved_quantity);
            self::assertSame(1, Auction::query()->whereNotNull('reservation_released_at')->count());
        } finally {
            $this->cleanupAuctionFixtures([$auctionOne->id, $auctionTwo->id], [$market->id], [$lot->id], [$lot->inventory_id], [$admin->id, $owner->id]);
        }
    }

    public function test_mysql_concurrent_inventory_change_and_bid_awards_are_serialized_and_idempotent(): void
    {
        $this->requireAuctionConcurrencySupport();
        [$admin, $owner, $buyerOne, $lot] = $this->context();
        $buyerTwo = User::factory()->create(['role' => 'buyer']);
        $adminTwo = User::factory()->create(['role' => 'admin']);
        $market = $this->market($lot, $owner, '10.00');
        $service = app(AuctionManagementService::class);
        $inventoryAuction = $service->create($this->auctionData($lot, ['quantity' => '9.00']), $admin);
        $service->verify($inventoryAuction, $admin, 'verified', 'Verified.');
        $bidAuction = $service->create($this->auctionData($lot, ['quantity' => '4.00']), $admin);
        // The second auction is kept pending until the first reservation test is resolved.
        $service->verify($bidAuction, $admin, 'verified', 'Verified.');

        $this->commitAuctionFixtures();
        $auctionIds = [$inventoryAuction->id, $bidAuction->id];
        $userIds = [$admin->id, $adminTwo->id, $owner->id, $buyerOne->id, $buyerTwo->id];
        try {
            $stockRace = $this->runConcurrentAuctionActions([
                ['action' => 'reserve_market', 'market_id' => $market->id, 'quantity' => '2.00', 'user_id' => $admin->id],
                ['action' => 'publish', 'auction_id' => $inventoryAuction->id, 'user_id' => $admin->id],
            ]);
            self::assertSame(1, count(array_filter($stockRace, fn (string $result): bool => str_starts_with($result, 'OK:'))));
            self::assertSame(1, count(array_filter($stockRace, fn (string $result): bool => $result === 'REJECTED')));

            DB::purge();
            $freshMarket = Market::query()->findOrFail($market->id);
            self::assertLessThanOrEqual(1000, (int) round(((float) $freshMarket->available_quantity + (float) $freshMarket->reserved_quantity) * 100));
            $service = app(AuctionManagementService::class);
            $service->cancel($inventoryAuction->fresh(), $admin, 'Concurrent stock check complete.');
            if (in_array('OK:inventory', $stockRace, true)) {
                DB::transaction(function () use ($market): void {
                    $lockedMarket = Market::query()->lockForUpdate()->findOrFail($market->id);
                    $lockedMarket->forceFill([
                        'available_quantity' => (float) $lockedMarket->available_quantity + 2,
                        'reserved_quantity' => (float) $lockedMarket->reserved_quantity - 2,
                    ])->save();
                });
            }
            $freshBidAuction = Auction::query()->findOrFail($bidAuction->id);
            $published = $service->publish($freshBidAuction, $admin);
            $published->forceFill(['opens_at' => now()->subSecond()])->save();
            $service->processSchedule();
            $this->commitAuctionFixtures();

            $sameKey = (string) str()->uuid();
            $bidResults = $this->runConcurrentAuctionActions([
                ['action' => 'bid', 'auction_id' => $bidAuction->id, 'user_id' => $buyerOne->id, 'amount' => '3.00', 'key' => (string) str()->uuid()],
                ['action' => 'bid', 'auction_id' => $bidAuction->id, 'user_id' => $buyerTwo->id, 'amount' => '4.50', 'key' => (string) str()->uuid()],
            ]);
            self::assertSame([], array_values(array_filter($bidResults, fn (string $result): bool => str_starts_with($result, 'ERROR:'))));
            self::assertGreaterThanOrEqual(1, count(array_filter($bidResults, fn (string $result): bool => str_starts_with($result, 'OK:'))));

            $duplicateResults = $this->runConcurrentAuctionActions([
                ['action' => 'bid', 'auction_id' => $bidAuction->id, 'user_id' => $buyerOne->id, 'amount' => '5.00', 'key' => $sameKey],
                ['action' => 'bid', 'auction_id' => $bidAuction->id, 'user_id' => $buyerOne->id, 'amount' => '5.00', 'key' => $sameKey],
            ]);
            self::assertCount(2, array_filter($duplicateResults, fn (string $result): bool => str_starts_with($result, 'OK:')));
            self::assertSame(1, count(array_unique(array_map(fn (string $result): string => substr($result, 3), $duplicateResults))));

            DB::purge();
            $freshBidAuction = Auction::query()->findOrFail($bidAuction->id);
            self::assertSame('5.00', Bid::query()->where('idempotency_key', $sameKey)->value('bid_amount'));
            self::assertSame('5.00', Bid::query()->where('auction_id', $bidAuction->id)->where('status', 'valid')->max('bid_amount'));

            $freshBidAuction->forceFill(['closes_at' => now()->subSecond()])->save();
            $service->processSchedule();
            $service->processSchedule();
            self::assertSame('pending_award', $freshBidAuction->fresh()->status);
            $this->commitAuctionFixtures();

            $awardResults = $this->runConcurrentAuctionActions([
                ['action' => 'award', 'auction_id' => $bidAuction->id, 'user_id' => $admin->id],
                ['action' => 'award', 'auction_id' => $bidAuction->id, 'user_id' => $adminTwo->id],
            ]);
            self::assertCount(2, array_filter($awardResults, fn (string $result): bool => str_starts_with($result, 'OK:')));
            self::assertSame(1, count(array_unique(array_map(fn (string $result): string => substr($result, 3), $awardResults))));

            DB::purge();
            self::assertSame(1, Order::query()->where('auction_id', $bidAuction->id)->count());
            self::assertSame('awarded', Auction::query()->findOrFail($bidAuction->id)->status);
            $freshMarket = Market::query()->findOrFail($market->id);
            self::assertSame('6.00', $freshMarket->available_quantity);
            self::assertSame('4.00', $freshMarket->reserved_quantity);
        } finally {
            $this->cleanupAuctionFixtures($auctionIds, [$market->id], [$lot->id], [$lot->inventory_id], $userIds);
        }
    }

    private function requireAuctionConcurrencySupport(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql' || ! function_exists('pcntl_fork') || ! function_exists('stream_socket_pair')) {
            self::markTestSkipped('Auction concurrency verification requires MySQL and PCNTL process support.');
        }
    }

    private function commitAuctionFixtures(): void
    {
        while (DB::connection()->transactionLevel() > 0) {
            DB::commit();
        }
        DB::disconnect();
    }

    /** @param list<array<string, mixed>> $actions @return list<string> */
    private function runConcurrentAuctionActions(array $actions): array
    {
        $workers = [];
        foreach ($actions as $action) {
            [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $pid = pcntl_fork();
            if ($pid === -1) {
                self::fail('Unable to fork an independent MySQL auction worker.');
            }
            if ($pid === 0) {
                fclose($parent);
                fread($child, 1);
                DB::purge();
                try {
                    $user = User::query()->findOrFail((int) ($action['user_id'] ?? 0));
                    $service = app(AuctionManagementService::class);
                    $result = match ($action['action']) {
                        'publish' => 'OK:'.($service->publish(Auction::query()->findOrFail((int) $action['auction_id']), $user)->status),
                        'cancel' => 'OK:'.($service->cancel(Auction::query()->findOrFail((int) $action['auction_id']), $user, 'Concurrent cancellation test.')->status),
                        'bid' => 'OK:'.$service->placeBid(Auction::query()->findOrFail((int) $action['auction_id']), $user, [
                            'bid_amount' => $action['amount'], 'idempotency_key' => $action['key'],
                        ])->id,
                        'award' => 'OK:'.$service->award(Auction::query()->findOrFail((int) $action['auction_id']), $user)->id,
                        'reserve_market' => $this->concurrentlyReserveMarket((int) $action['market_id'], (float) $action['quantity']),
                        default => throw new \InvalidArgumentException('Unknown concurrency action.'),
                    };
                    fwrite($child, $result);
                } catch (ValidationException) {
                    fwrite($child, 'REJECTED');
                } catch (\Throwable $exception) {
                    fwrite($child, 'ERROR:'.$exception::class.':'.($exception->getCode() ?: '0'));
                }
                fclose($child);
                exit(0);
            }
            fclose($child);
            stream_set_timeout($parent, 30);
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

    private function concurrentlyReserveMarket(int $marketId, float $quantity): string
    {
        return DB::transaction(function () use ($marketId, $quantity): string {
            $market = Market::query()->lockForUpdate()->findOrFail($marketId);
            usleep(200_000);
            if ((float) $market->available_quantity < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Not enough unreserved market inventory.']);
            }
            $market->forceFill([
                'available_quantity' => (float) $market->available_quantity - $quantity,
                'reserved_quantity' => (float) $market->reserved_quantity + $quantity,
            ])->save();

            return 'OK:inventory';
        });
    }

    /** @param list<int> $auctionIds @param list<int> $marketIds @param list<int> $lotIds @param list<int> $inventoryIds @param list<int> $userIds */
    private function cleanupAuctionFixtures(array $auctionIds, array $marketIds, array $lotIds, array $inventoryIds, array $userIds): void
    {
        DB::purge();
        $orderIds = DB::table('orders')->whereIn('auction_id', $auctionIds)->pluck('id');
        if (Schema::hasTable('order_shipment_events') && $orderIds->isNotEmpty()) {
            DB::table('order_shipment_events')->whereIn('order_id', $orderIds)->delete();
        }
        DB::table('orders')->whereIn('auction_id', $auctionIds)->delete();
        DB::table('bids')->whereIn('auction_id', $auctionIds)->delete();
        DB::table('auction_events')->whereIn('auction_id', $auctionIds)->delete();
        DB::table('auction_participants')->whereIn('auction_id', $auctionIds)->delete();
        DB::table('auction_authorizations')->whereIn('auction_id', $auctionIds)->delete();
        DB::table('auctions')->whereIn('id', $auctionIds)->delete();
        DB::table('markets')->whereIn('id', $marketIds)->delete();
        DB::table('lots')->whereIn('id', $lotIds)->delete();
        DB::table('inventories')->whereIn('id', $inventoryIds)->delete();
        if (Schema::hasColumn('notifications', 'user_id')) {
            DB::table('notifications')->whereIn('user_id', $userIds)->delete();
        }
        DB::table('users')->whereIn('id', $userIds)->delete();
    }

    private function market(Lot $lot, User $owner, string $quantity): Market
    {
        return Market::query()->create([
            'lot_id' => $lot->id,
            'user_id' => $owner->id,
            'title' => 'Concurrent auction coffee',
            'quantity' => $quantity,
            'available_quantity' => $quantity,
            'reserved_quantity' => '0.00',
            'unit' => 'kg',
            'currency' => 'USD',
            'price_per_unit' => '2.00',
            'pricing_type' => 'fixed',
            'status' => 'live',
            'is_public' => true,
        ]);
    }

    /** @return array{User, User, User, Lot} */
    private function context(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $inventory = Inventory::query()->create([
            'user_id' => $owner->id,
            'status' => Inventory::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);
        $lot = Lot::query()->create([
            'user_id' => $owner->id,
            'inventory_id' => $inventory->id,
            'lot_number' => 'LOT-'.str()->upper(str()->random(8)),
            'lot_name' => 'Uganda Robusta',
            'variety' => 'Robusta',
            'process' => 'Natural',
            'grade' => 'Screen 18',
            'quantity_bags' => 100,
            'bag_weight_kg' => '1.00',
            'net_weight_kg' => '100.00',
            'status' => 'active',
        ]);

        return [$admin, $owner, $buyer, $lot];
    }

    /** @param array<string, mixed> $override */
    private function auctionData(Lot $lot, array $override = []): array
    {
        $open = now('Africa/Kampala')->addMinutes(1);
        return array_replace([
            'lot_id' => $lot->id,
            'relationship' => 'Authorized agent',
            'authorization_type' => 'Proof of ownership',
            'quantity' => '4.00',
            'starting_price' => '2.00',
            'reserve_price' => '2.50',
            'bid_increment' => '0.50',
            'currency' => 'USD',
            'unit' => 'kg',
            'opens_at' => $open->format('Y-m-d H:i:s'),
            'closes_at' => $open->copy()->addHour()->format('Y-m-d H:i:s'),
            'timezone' => 'Africa/Kampala',
            'eligibility_type' => 'verified_buyers',
            'selling_basis' => 'FOB',
            'delivery_location' => 'Kampala',
            'payment_terms' => 'Payment pending contract terms.',
        ], $override);
    }
}
