<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table): void {
            $table->date('cooperative_joined_at')->nullable()->after('cooperative_id');
            $table->string('membership_category', 100)->nullable()->after('cooperative_joined_at');
            $table->string('membership_status', 30)->nullable()->after('membership_category')->index();
            $table->text('membership_notes')->nullable()->after('membership_status');
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table): void {
            $table->dropIndex(['membership_status']);
            $table->dropColumn(['cooperative_joined_at', 'membership_category', 'membership_status', 'membership_notes']);
        });
    }
};
