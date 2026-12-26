<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('farmer_registrations')) {
            Schema::create('farmer_registrations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('farmer_id')->unique()->constrained('farmers')->cascadeOnDelete();
                $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->index('admin_user_id');
                $table->timestamps();
            });
        }

        // Preserve original attribution and registration time before a later
        // migration removes the legacy column from farmers.
        if (Schema::hasColumn('farmers', 'created_by_user_id')) {
            DB::table('farmers')
                ->whereNotNull('created_by_user_id')
                ->orderBy('id')
                ->chunkById(500, function ($farmers): void {
                    $now = now();
                    $rows = $farmers->map(fn ($farmer): array => [
                        'farmer_id' => $farmer->id,
                        'admin_user_id' => $farmer->created_by_user_id,
                        'created_at' => $farmer->created_at ?? $now,
                        'updated_at' => $farmer->created_at ?? $now,
                    ])->all();

                    DB::table('farmer_registrations')->insertOrIgnore($rows);
                });
        }
    }

    public function down(): void
    {
        // The preceding drop-column migration restores attribution before this
        // table is removed during rollback.
        Schema::dropIfExists('farmer_registrations');
    }
};
