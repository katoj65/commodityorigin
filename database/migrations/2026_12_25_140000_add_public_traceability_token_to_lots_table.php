<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lots', function (Blueprint $table): void {
            // Existing lots receive a stable opaque token the first time their
            // profile is opened or they are published. The unique index also
            // protects tokens generated concurrently.
            $table->string('public_traceability_token', 36)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('lots', function (Blueprint $table): void {
            $table->dropUnique(['public_traceability_token']);
            $table->dropColumn('public_traceability_token');
        });
    }
};
