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
        if (Schema::hasColumn('farmers', 'created_by_user_id')) {
            $dropCreatorColumn = function (): void {
                Schema::table('farmers', function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('created_by_user_id');
                });
            };

            if (DB::connection()->getDriverName() === 'sqlite') {
                Schema::withoutForeignKeyConstraints($dropCreatorColumn);
            } else {
                $dropCreatorColumn();
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('farmers', 'created_by_user_id')) {
            $restoreCreatorColumn = function (): void {
                Schema::table('farmers', function (Blueprint $table): void {
                    $table->foreignId('created_by_user_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('users')
                        ->nullOnDelete();
                });
            };

            if (DB::connection()->getDriverName() === 'sqlite') {
                Schema::withoutForeignKeyConstraints($restoreCreatorColumn);
            } else {
                $restoreCreatorColumn();
            }
        }

        // Restore the old value while the registration table still exists.
        if (Schema::hasTable('farmer_registrations')) {
            foreach (DB::table('farmer_registrations')->whereNotNull('admin_user_id')->get(['farmer_id', 'admin_user_id']) as $registration) {
                DB::table('farmers')
                    ->where('id', $registration->farmer_id)
                    ->whereNull('created_by_user_id')
                    ->update(['created_by_user_id' => $registration->admin_user_id]);
            }
        }
    }
};
