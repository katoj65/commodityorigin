<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (! Schema::hasColumn('farms', 'created_by_user_id')) {
            Schema::table('farms', function (Blueprint $table): void {
                $table->foreignId('created_by_user_id')
                    ->nullable()
                    ->index()
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        // Keep every existing user_id value intact, but make new farm rows
        // independent of this ambiguous legacy relationship. Most
        // importantly, deleting a linked user must never delete a farm.
        if (Schema::hasColumn('farms', 'user_id')) {
            $replaceLegacyForeignKey = function (): void {
                Schema::table('farms', function (Blueprint $table): void {
                    $table->dropForeign(['user_id']);
                });

                Schema::table('farms', function (Blueprint $table): void {
                    $table->unsignedBigInteger('user_id')->nullable()->change();
                });

                Schema::table('farms', function (Blueprint $table): void {
                    $table->foreign('user_id')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            };

            Schema::withoutForeignKeyConstraints($replaceLegacyForeignKey);
        }
    }

    public function down(): void
    {
        // Keep the safe legacy foreign key behavior on rollback. Restoring
        // its former cascade action could delete farm records if a user is
        // later removed. Farms created in this phase also need nullable
        // user_id, so that column remains nullable.
        if (Schema::hasColumn('farms', 'created_by_user_id')) {
            Schema::table('farms', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('created_by_user_id');
            });
        }
    }
};
