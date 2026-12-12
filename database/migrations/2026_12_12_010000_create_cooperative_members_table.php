<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cooperative_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cooperative_id')->constrained()->restrictOnDelete();
            $table->foreignId('farmer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('member_number', 50)->nullable()->unique();
            $table->string('member_type', 20)->index();
            $table->string('business_name')->nullable();
            $table->string('business_registration_number', 100)->nullable()->index();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender', 20)->nullable();
            $table->string('national_id', 50)->nullable()->index();
            $table->string('telephone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('country')->nullable();
            $table->string('region')->nullable();
            $table->string('district')->nullable();
            $table->string('county')->nullable();
            $table->string('subcounty')->nullable();
            $table->string('parish')->nullable();
            $table->string('village')->nullable();
            $table->string('address')->nullable();
            $table->date('membership_date')->nullable();
            $table->string('membership_category', 100)->nullable();
            $table->string('membership_status', 30)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cooperative_id', 'member_type']);
        });

        // Preserve every existing cooperative-linked farmer as a Farmer-type
        // membership, retaining the existing farmers.cooperative_id data.
        DB::table('farmers')
            ->whereNotNull('cooperative_id')
            ->orderBy('id')
            ->chunkById(500, function ($farmers): void {
                foreach ($farmers as $farmer) {
                    DB::table('cooperative_members')->insert([
                        'cooperative_id' => $farmer->cooperative_id,
                        'farmer_id' => $farmer->id,
                        'member_number' => 'COOPM-FMR-'.str_pad((string) $farmer->id, 8, '0', STR_PAD_LEFT),
                        'member_type' => 'farmer',
                        'first_name' => $farmer->first_name,
                        'middle_name' => $farmer->middle_name,
                        'last_name' => $farmer->last_name,
                        'gender' => $farmer->gender,
                        'national_id' => $farmer->national_id,
                        'telephone' => $farmer->tel,
                        'email' => $farmer->email,
                        'country' => $farmer->country,
                        'region' => $farmer->region,
                        'district' => $farmer->district,
                        'county' => $farmer->county,
                        'subcounty' => $farmer->subcounty,
                        'parish' => $farmer->parish,
                        'village' => $farmer->village,
                        'membership_date' => $farmer->cooperative_joined_at,
                        'membership_category' => $farmer->membership_category,
                        'membership_status' => $farmer->membership_status ?: 'active',
                        'notes' => $farmer->membership_notes,
                        'created_at' => $farmer->created_at,
                        'updated_at' => $farmer->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('cooperative_members') && DB::table('cooperative_members')->exists()) {
            throw new RuntimeException('Cannot drop cooperative_members while membership records exist. Export and reconcile membership history before rollback.');
        }

        Schema::dropIfExists('cooperative_members');
    }
};
