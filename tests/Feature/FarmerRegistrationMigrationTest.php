<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

class FarmerRegistrationMigrationTest extends BaseTestCase
{
    public function test_existing_registration_attribution_is_backfilled_before_column_removal_and_restored_on_rollback(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('farmers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('farmer_number')->unique();
            $table->timestamps();
        });

        DB::table('users')->insert([['id' => 1], ['id' => 2]]);
        DB::table('farmers')->insert([
            [
                'id' => 11,
                'user_id' => 2,
                'created_by_user_id' => 1,
                'farmer_number' => 'FMR-LEGACY-001',
                'created_at' => '2025-02-03 04:05:06',
                'updated_at' => '2025-03-04 05:06:07',
            ],
            [
                'id' => 12,
                'user_id' => null,
                'created_by_user_id' => null,
                'farmer_number' => 'FMR-LEGACY-002',
                'created_at' => '2024-06-07 08:09:10',
                'updated_at' => '2024-07-08 09:10:11',
            ],
        ]);

        $registrationMigration = require database_path('migrations/2026_12_06_130000_create_farmer_registrations_table.php');
        $registrationMigration->up();
        $this->assertDatabaseHas('farmer_registrations', [
            'farmer_id' => 11,
            'admin_user_id' => 1,
            'created_at' => '2025-02-03 04:05:06',
        ]);
        $this->assertDatabaseMissing('farmer_registrations', ['farmer_id' => 12]);

        $dropColumnMigration = require database_path('migrations/2026_12_06_140000_drop_created_by_user_id_from_farmers_table.php');
        $dropColumnMigration->up();
        $this->assertFalse(Schema::hasColumn('farmers', 'created_by_user_id'));
        $this->assertDatabaseHas('farmers', [
            'id' => 11,
            'user_id' => 2,
            'farmer_number' => 'FMR-LEGACY-001',
        ]);
        $this->assertDatabaseHas('farmer_registrations', [
            'farmer_id' => 11,
            'admin_user_id' => 1,
        ]);

        $dropColumnMigration->down();
        $this->assertDatabaseHas('farmers', ['id' => 11, 'created_by_user_id' => 1]);
        $registrationMigration->down();

        $this->assertFalse(Schema::hasTable('farmer_registrations'));
        $this->assertDatabaseHas('farmers', [
            'id' => 11,
            'user_id' => 2,
            'created_by_user_id' => 1,
            'farmer_number' => 'FMR-LEGACY-001',
        ]);
    }
}
