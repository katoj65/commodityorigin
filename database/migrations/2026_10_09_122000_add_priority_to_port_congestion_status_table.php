<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('port_congestion_status', function (Blueprint $table): void {
            $table->unsignedInteger('priority')->default(0)->after('congestion_level');
        });
    }

    public function down(): void
    {
        Schema::table('port_congestion_status', function (Blueprint $table): void {
            $table->dropColumn('priority');
        });
    }
};
