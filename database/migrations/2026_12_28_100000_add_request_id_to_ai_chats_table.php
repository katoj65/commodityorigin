<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_chats', function (Blueprint $table): void {
            $table->uuid('request_id')->nullable()->after('message');
            $table->unique(
                ['user_id', 'request_id', 'role'],
                'ai_chats_user_request_role_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('ai_chats', function (Blueprint $table): void {
            $table->dropUnique('ai_chats_user_request_role_unique');
            $table->dropColumn('request_id');
        });
    }
};
