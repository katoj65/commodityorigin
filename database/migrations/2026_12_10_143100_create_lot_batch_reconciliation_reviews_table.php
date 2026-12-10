<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lot_batch_reconciliation_reviews', function (Blueprint $table): void {
            $table->id();
            // Keep the append-only review if an administrator later performs
            // an explicitly approved removal; original link ID is snapshotted.
            $table->foreignId('lot_batch_id')->nullable()->constrained('lot_batch')->nullOnDelete();
            $table->foreignId('admin_user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 40);
            $table->json('original_values');
            $table->json('approved_values')->nullable();
            $table->text('reason');
            $table->string('action_performed', 80)->default('review_recorded_only');
            $table->timestamps();
            $table->index(['lot_batch_id', 'created_at'], 'lot_batch_review_history_idx');
            $table->index(['decision', 'created_at'], 'lot_batch_review_decision_idx');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('lot_batch_reconciliation_reviews')
            && DB::table('lot_batch_reconciliation_reviews')->exists()) {
            throw new RuntimeException('Cannot roll back while reconciliation decisions exist. Export and retain the audit history first.');
        }

        Schema::dropIfExists('lot_batch_reconciliation_reviews');
    }
};
