<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\User;
use App\Services\BatchService;
use App\Services\LotService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Opt-in tests against a separately provisioned, migrated MySQL/InnoDB test DB.
 * Nothing runs unless LOT_BATCH_MYSQL_TEST_DATABASE explicitly ends in _test.
 */
#[Group('mysql-lot-batch-concurrency')]
class MySqlLotBatchConcurrencyTest extends TestCase
{
    private string $suffix;

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<int> */
    private array $lotIds = [];

    /** @var list<int> */
    private array $batchIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $database = (string) env('LOT_BATCH_MYSQL_TEST_DATABASE', '');
        if ($database === '' || ! str_ends_with($database, '_test') || $database === 'commodityorigin') {
            $this->markTestSkipped('Set LOT_BATCH_MYSQL_TEST_DATABASE to a pre-migrated, dedicated MySQL database ending in _test.');
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.driver' => 'mysql',
            'database.connections.mysql.host' => env('LOT_BATCH_MYSQL_TEST_HOST', '127.0.0.1'),
            'database.connections.mysql.port' => env('LOT_BATCH_MYSQL_TEST_PORT', '3306'),
            'database.connections.mysql.database' => $database,
            'database.connections.mysql.username' => env('LOT_BATCH_MYSQL_TEST_USERNAME', ''),
            'database.connections.mysql.password' => env('LOT_BATCH_MYSQL_TEST_PASSWORD', ''),
        ]);
        DB::purge('mysql');
        try {
            DB::connection('mysql')->getPdo();
        } catch (\Throwable $exception) {
            $this->markTestSkipped('The explicitly configured MySQL test database is unavailable.');
        }

        if (DB::connection()->getDriverName() !== 'mysql'
            || ! collect(['users', 'lots', 'batches', 'lot_batch'])->every(fn (string $table): bool => Schema::hasTable($table))
            || ! Schema::hasColumn('lot_batch', 'previous_batch_status')) {
            $this->markTestSkipped('The dedicated MySQL database must already have the application schema and lot_batch status history column.');
        }

        $this->suffix = strtoupper(bin2hex(random_bytes(5)));
    }

    protected function tearDown(): void
    {
        if (config('database.default') === 'mysql' && $this->userIds !== []) {
            DB::table('lot_batch')->whereIn('user_id', $this->userIds)->delete();
            DB::table('lots')->whereIn('id', $this->lotIds)->delete();
            DB::table('batches')->whereIn('id', $this->batchIds)->delete();
            DB::table('users')->whereIn('id', $this->userIds)->delete();
        }

        parent::tearDown();
    }

    public function test_competing_requests_cannot_assign_one_batch_to_different_lots(): void
    {
        $user = $this->makeUser();
        $batch = $this->makeBatch($user, 100);
        $lots = [$this->makeLot($user, 100), $this->makeLot($user, 100)];

        $results = $this->runConcurrently([
            fn () => app(LotService::class)->attachBatch($lots[0], $batch, $user->id, 60),
            fn () => app(LotService::class)->attachBatch($lots[1], $batch, $user->id, 60),
        ]);

        self::assertSame(1, count(array_filter($results, fn (string $result) => str_starts_with($result, 'OK'))));
        self::assertSame(1, LotBatch::query()->where('batch_id', $batch->id)->count());
    }

    public function test_competing_requests_cannot_overallocate_one_lot_with_different_batches(): void
    {
        $user = $this->makeUser();
        $lot = $this->makeLot($user, 100);
        $batches = [$this->makeBatch($user, 70), $this->makeBatch($user, 70)];

        $results = $this->runConcurrently([
            fn () => app(LotService::class)->attachBatch($lot, $batches[0], $user->id, 70),
            fn () => app(LotService::class)->attachBatch($lot, $batches[1], $user->id, 70),
        ]);

        self::assertSame(1, count(array_filter($results, fn (string $result) => str_starts_with($result, 'OK'))));
        self::assertLessThanOrEqual(100.0, (float) LotBatch::query()->where('lot_id', $lot->id)->sum('allocation_kg'));
    }

    public function test_concurrent_batch_edit_and_assignment_leave_weight_above_allocation(): void
    {
        $user = $this->makeUser();
        $batch = $this->makeBatch($user, 100);
        $lot = $this->makeLot($user, 100);

        $results = $this->runConcurrently([
            fn () => app(BatchService::class)->update($batch, $this->batchUpdate($batch, '60.00')),
            fn () => app(LotService::class)->attachBatch($lot, $batch, $user->id, 50),
        ]);

        self::assertCount(2, array_filter($results, fn (string $result) => str_starts_with($result, 'OK')));
        self::assertGreaterThanOrEqual((float) LotBatch::query()->where('batch_id', $batch->id)->sum('allocation_kg'), (float) $batch->fresh()->weight);
    }

    public function test_concurrent_lot_edit_and_attachment_cannot_leave_lot_overallocated(): void
    {
        $user = $this->makeUser();
        $batch = $this->makeBatch($user, 100);
        $lot = $this->makeLot($user, 100);

        $results = $this->runConcurrently([
            fn () => app(LotService::class)->update($lot, ['quantity_bags' => 1, 'bag_weight_kg' => '50.00']),
            fn () => app(LotService::class)->attachBatch($lot, $batch, $user->id, 70),
        ]);

        self::assertSame(1, count(array_filter($results, fn (string $result) => str_starts_with($result, 'OK'))));
        self::assertLessThanOrEqual((float) $lot->fresh()->net_weight_kg, (float) LotBatch::query()->where('lot_id', $lot->id)->sum('allocation_kg'));
    }

    public function test_validation_failure_rolls_back_relationship_and_batch_status(): void
    {
        $user = $this->makeUser();
        $batch = $this->makeBatch($user, 100);
        $lot = $this->makeLot($user, 100);

        try {
            app(LotService::class)->attachBatch($lot, $batch, $user->id, 100.01);
            self::fail('The invalid allocation should be rejected.');
        } catch (\Illuminate\Validation\ValidationException) {
            self::assertSame(0, LotBatch::query()->where('batch_id', $batch->id)->count());
            self::assertSame('received', $batch->fresh()->status);
        }
    }

    /** @param list<callable(): mixed> $work @return list<string> */
    private function runConcurrently(array $work): array
    {
        if (! function_exists('pcntl_fork') || ! function_exists('stream_socket_pair')) {
            self::markTestSkipped('PCNTL is required to run concurrent MySQL workers.');
        }

        DB::disconnect('mysql');
        $workers = [];
        foreach ($work as $callback) {
            [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $pid = pcntl_fork();
            if ($pid === 0) {
                fclose($parent);
                fread($child, 1); // Parent releases all workers together.
                DB::purge('mysql');
                try {
                    DB::connection('mysql')->getPdo();
                    $callback();
                    fwrite($child, 'OK');
                } catch (\Throwable $exception) {
                    fwrite($child, 'ERR:'.$exception::class);
                }
                fclose($child);
                exit(0);
            }

            fclose($child);
            $workers[] = ['pid' => $pid, 'stream' => $parent];
        }

        foreach ($workers as $worker) fwrite($worker['stream'], 'G');
        $results = [];
        foreach ($workers as $worker) {
            $results[] = stream_get_contents($worker['stream']);
            fclose($worker['stream']);
            pcntl_waitpid($worker['pid'], $status);
        }
        DB::purge('mysql');
        DB::connection('mysql')->getPdo();

        return $results;
    }

    private function makeUser(): User
    {
        $user = User::factory()->create();
        $this->userIds[] = $user->id;
        return $user;
    }

    private function makeBatch(User $user, float $weight): Batch
    {
        $batch = Batch::query()->create([
            'user_id' => $user->id, 'batch_number' => 'MYSQL-B-'.$this->suffix.'-'.count($this->batchIds),
            'warehouse_location' => 'Test', 'quantity' => 2, 'weight' => $weight, 'status' => 'received',
        ]);
        $this->batchIds[] = $batch->id;
        return $batch;
    }

    private function makeLot(User $user, float $weight): Lot
    {
        $lot = Lot::query()->create([
            'user_id' => $user->id, 'lot_number' => 'MYSQL-L-'.$this->suffix.'-'.count($this->lotIds),
            'process' => 'Washed', 'grade' => 'A1', 'quantity_bags' => 2, 'bag_weight_kg' => $weight / 2,
            'net_weight_kg' => $weight, 'status' => 'draft',
        ]);
        $this->lotIds[] = $lot->id;
        return $lot;
    }

    private function batchUpdate(Batch $batch, string $weight): array
    {
        return [
            'batch_number' => $batch->batch_number, 'variety' => 'Arabica', 'warehouse_location' => 'Test',
            'quantity_bags' => 2, 'net_weight_kg' => $weight, 'price' => 0, 'currency' => 'USD',
            'moisture_content' => null, 'processing_date' => now()->toDateString(), 'processing_method' => 'Washed',
            'drying_method' => 'Sun dried', 'drying_duration' => null, 'milling_status' => null,
            'screen_size' => null, 'defect_count' => null, 'cup_score' => null, 'notes' => null,
        ];
    }
}
