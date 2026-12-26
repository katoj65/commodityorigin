<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve legacy RFQ owner IDs while allowing admin-created buyer
        // business requests to have no stakeholder user account attached.
        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->string('request_number')->nullable()->unique();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('unit', 8)->default('kg');
            $table->string('screen_size')->nullable();
            $table->text('quality_specifications')->nullable();
            $table->string('processing_method')->nullable();
            $table->string('destination')->nullable();
            $table->date('preferred_delivery_date')->nullable();
            $table->decimal('target_price', 14, 4)->nullable();
            $table->string('currency', 3)->nullable();
            $table->uuid('submission_token')->nullable()->unique();
            $table->timestamp('published_at')->nullable();
            $table->index(['status', 'published_at']);
            $table->index(['crop_type', 'status']);
            $table->decimal('amount', 10, 2)->nullable()->change();
            $table->string('status', 32)->default('pending')->change();
        });

        DB::table('lot_requests')
            ->whereNull('request_number')
            ->orderBy('id')
            ->select(['id'])
            ->chunkById(500, function ($requests): void {
                foreach ($requests as $request) {
                    DB::table('lot_requests')->where('id', $request->id)->update([
                        'request_number' => 'BRQ-'.str_pad((string) $request->id, 8, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (DB::table('lot_requests')->exists()) {
            throw new RuntimeException('Cannot safely roll back Buyer Requests while lot_requests contains records. Export and migrate request data before retrying rollback.');
        }

        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->dropIndex(['status', 'published_at']);
            $table->dropIndex(['crop_type', 'status']);
            $table->dropUnique(['request_number']);
            $table->dropUnique(['submission_token']);
            $table->dropConstrainedForeignId('business_profile_id');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn([
                'request_number',
                'unit',
                'screen_size',
                'quality_specifications',
                'processing_method',
                'destination',
                'preferred_delivery_date',
                'target_price',
                'currency',
                'submission_token',
                'published_at',
            ]);
            $table->decimal('amount', 10, 2)->nullable(false)->change();
            $table->enum('status', ['pending', 'approved', 'rejected', 'fulfilled'])->default('pending')->change();
        });

        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        Schema::table('lot_requests', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
