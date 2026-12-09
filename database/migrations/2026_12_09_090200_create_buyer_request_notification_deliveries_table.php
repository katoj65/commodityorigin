<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'buyer_request_notification_deliveries';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lot_request_id')->constrained('lot_requests', 'id', 'brnd_notif_lot_request_fk')->restrictOnDelete();
                $table->foreignId('business_profile_id')->constrained('business_profiles', 'id', 'brnd_notif_business_profile_fk')->restrictOnDelete();
                $table->string('recipient');
                $table->string('status', 24)->default('queued');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();

                $table->unique(['lot_request_id', 'business_profile_id'], 'buyer_request_delivery_request_business_unique');
                $table->index(['status', 'created_at'], 'buyer_request_delivery_status_created_idx');
            });
        }

        // MySQL DDL is not transactional: the previous migration attempt may
        // have created the table and its first foreign key before a later
        // constraint failed. Ensure the remaining schema pieces on retry.
        $this->ensureForeignKey($tableName, 'lot_request_id', 'lot_requests', 'brnd_notif_lot_request_fk');
        $this->ensureForeignKey($tableName, 'business_profile_id', 'business_profiles', 'brnd_notif_business_profile_fk');
        $this->ensureIndex($tableName, 'buyer_request_delivery_request_business_unique', ['lot_request_id', 'business_profile_id'], true);
        $this->ensureIndex($tableName, 'buyer_request_delivery_status_created_idx', ['status', 'created_at']);
    }

    private function ensureForeignKey(string $table, string $column, string $referencedTable, string $name): void
    {
        if ($this->foreignKeyExists($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $name): void {
            $blueprint->foreign($column, $name)
                ->references('id')
                ->on($referencedTable)
                ->restrictOnDelete();
        });
    }

    private function ensureIndex(string $table, string $name, array $columns, bool $unique = false): void
    {
        if ($this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name, $unique): void {
            if ($unique) {
                $blueprint->unique($columns, $name);
                return;
            }

            $blueprint->index($columns, $name);
        });
    }

    private function foreignKeyExists(string $table, string $column): bool
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            return DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('COLUMN_NAME', $column)
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();
        }

        if ($driver === 'sqlite') {
            return collect(DB::select('PRAGMA foreign_key_list("'.$table.'")'))
                ->contains(fn (object $foreignKey): bool => $foreignKey->from === $column);
        }

        return false;
    }

    private function indexExists(string $table, string $name): bool
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            return DB::table('information_schema.STATISTICS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('INDEX_NAME', $name)
                ->exists();
        }

        if ($driver === 'sqlite') {
            return collect(DB::select('PRAGMA index_list("'.$table.'")'))
                ->contains(fn (object $index): bool => $index->name === $name);
        }

        return false;
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('lot_requests')->exists()
            || \Illuminate\Support\Facades\DB::table('buyer_request_notification_deliveries')->exists()) {
            throw new RuntimeException('Cannot safely roll back Buyer Requests while request or notification history exists. Export and migrate the data before retrying rollback.');
        }

        Schema::dropIfExists('buyer_request_notification_deliveries');
    }
};
