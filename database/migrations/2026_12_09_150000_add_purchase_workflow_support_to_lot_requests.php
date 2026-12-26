<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lot_request_quotes', function (Blueprint $table): void {
            $table->foreignId('submitted_by_user_id')->nullable()->after('seller_user_id')->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('current_version')->default(1);
            $table->decimal('total_value', 20, 4)->nullable();
            $table->text('quality_specifications')->nullable();
            $table->string('processing_method')->nullable();
            $table->string('destination')->nullable();
            $table->string('incoterm')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('packaging')->nullable();
            $table->text('quality_conditions')->nullable();
            $table->text('inspection_conditions')->nullable();
            $table->text('additional_conditions')->nullable();
        });

        Schema::create('lot_request_participations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->restrictOnDelete();
            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('interested');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->unique(['lot_request_id', 'business_profile_id'], 'lr_participation_request_business_uq');
            $table->index(['business_profile_id', 'status'], 'lr_participation_business_status_ix');
        });

        Schema::create('lot_request_quote_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_quote_id')->constrained('lot_request_quotes')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('quote_data');
            $table->string('status', 24);
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['lot_request_quote_id', 'version'], 'lr_quote_version_uq');
        });

        Schema::create('lot_request_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_id')->constrained('lot_requests')->restrictOnDelete();
            $table->foreignId('lot_request_quote_id')->nullable()->constrained('lot_request_quotes')->nullOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_key', 120)->nullable()->unique();
            $table->string('event_type', 48);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('message')->nullable();
            $table->json('event_data')->nullable();
            $table->timestamps();
            $table->index(['lot_request_id', 'created_at'], 'lr_activity_request_created_ix');
            $table->index(['event_type', 'created_at'], 'lr_activity_type_created_ix');
        });

        Schema::create('lot_request_event_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lot_request_activity_id')->constrained('lot_request_activities')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_key', 64)->unique();
            $table->string('channel', 16)->default('email');
            $table->string('recipient')->nullable();
            $table->string('status', 24)->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['lot_request_activity_id', 'user_id', 'channel'], 'lr_event_delivery_recipient_uq');
            $table->index(['status', 'created_at'], 'lr_event_delivery_status_created_ix');
        });

        // Preserve the current state of existing quotations as immutable v1
        // history so legacy offers remain reviewable through the new workflow.
        DB::table('lot_request_quotes')->orderBy('id')->chunkById(500, function ($quotes): void {
            foreach ($quotes as $quote) {
                $recordedAt = $quote->created_at ?: now()->toDateTimeString();
                DB::table('lot_request_quote_versions')->insert([
                    'lot_request_quote_id' => $quote->id,
                    'version' => 1,
                    'submitted_by_user_id' => $quote->submitted_by_user_id ?: ($quote->seller_user_id ?: $quote->created_by_user_id),
                    'quote_data' => json_encode([
                        'quantity' => (float) $quote->quantity,
                        'unit' => $quote->unit,
                        'unit_price' => (float) $quote->unit_price,
                        'total_value' => $quote->total_value !== null ? (float) $quote->total_value : (float) $quote->quantity * (float) $quote->unit_price,
                        'currency' => $quote->currency,
                        'origin' => $quote->origin,
                        'available_from' => $quote->available_from,
                        'delivery_terms' => $quote->delivery_terms,
                        'valid_until' => $quote->valid_until,
                        'notes' => $quote->notes,
                        'quality_specifications' => $quote->quality_specifications,
                        'processing_method' => $quote->processing_method,
                        'destination' => $quote->destination,
                        'incoterm' => $quote->incoterm,
                        'expected_delivery_date' => $quote->expected_delivery_date,
                        'payment_terms' => $quote->payment_terms,
                        'packaging' => $quote->packaging,
                        'quality_conditions' => $quote->quality_conditions,
                        'inspection_conditions' => $quote->inspection_conditions,
                        'additional_conditions' => $quote->additional_conditions,
                    ], JSON_THROW_ON_ERROR),
                    'status' => $quote->status ?: 'submitted',
                    'submitted_at' => $recordedAt,
                    'created_at' => $recordedAt,
                    'updated_at' => $quote->updated_at ?: $recordedAt,
                ]);

                DB::table('lot_request_participations')->updateOrInsert(
                    ['lot_request_id' => $quote->lot_request_id, 'business_profile_id' => $quote->business_profile_id],
                    [
                        'accepted_by_user_id' => $quote->submitted_by_user_id ?: ($quote->seller_user_id ?: $quote->created_by_user_id),
                        'status' => 'quoted',
                        'accepted_at' => $recordedAt,
                        'withdrawn_at' => null,
                        'created_at' => $recordedAt,
                        'updated_at' => $quote->updated_at ?: $recordedAt,
                    ],
                );
            }
        });
    }

    public function down(): void
    {
        foreach ([
            'lot_request_event_deliveries',
            'lot_request_activities',
            'lot_request_quote_versions',
            'lot_request_participations',
        ] as $table) {
            if (Schema::hasTable($table) && \Illuminate\Support\Facades\DB::table($table)->exists()) {
                throw new RuntimeException("Cannot roll back purchase workflow while {$table} contains records.");
            }
        }

        Schema::dropIfExists('lot_request_event_deliveries');
        Schema::dropIfExists('lot_request_activities');
        Schema::dropIfExists('lot_request_quote_versions');
        Schema::dropIfExists('lot_request_participations');

        Schema::table('lot_request_quotes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submitted_by_user_id');
            $table->dropColumn([
                'current_version', 'total_value', 'quality_specifications', 'processing_method',
                'destination', 'incoterm', 'expected_delivery_date', 'payment_terms', 'packaging',
                'quality_conditions', 'inspection_conditions', 'additional_conditions',
            ]);
        });
    }
};
