<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_sustainability_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_id')->constrained()->restrictOnDelete();
            $table->string('category', 40);
            $table->string('metric_name', 255);
            $table->text('description')->nullable();
            $table->decimal('measured_value', 14, 4)->nullable();
            $table->string('unit', 50)->nullable();
            $table->date('observation_date')->nullable();
            $table->string('assessment_method', 255)->nullable();
            $table->string('data_source', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['farm_id', 'category', 'observation_date'], 'farm_sustainability_metrics_farm_category_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_sustainability_metrics');
    }
};
