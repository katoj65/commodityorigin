<?php

namespace App\Actions\Jetstream;

use App\Models\User;
use App\Models\LotBatch;
use App\Models\Lot;
use App\Models\Batch;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        try {
            DB::transaction(function () use ($user): void {
                User::query()->lockForUpdate()->findOrFail($user->id);

                // Match attachment lock order. This closes the race where an
                // assignment could commit after the history check but before
                // the account's cascading batch deletion.
                Lot::query()->where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get(['id']);
                Batch::query()->where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get(['id']);

                $hasLotBatchHistory = LotBatch::query()
                    ->where('user_id', $user->id)
                    ->orWhereHas('batch', fn ($query) => $query->where('user_id', $user->id))
                    ->orWhereHas('lot', fn ($query) => $query->where('user_id', $user->id))
                    ->exists();

                if ($hasLotBatchHistory) {
                    throw ValidationException::withMessages([
                        'password' => 'This account is linked to lot and batch traceability history. Deletion is blocked to preserve those records. Contact an administrator to deactivate or anonymise the account through an approved process.',
                    ]);
                }

                if (Schema::hasTable('lot_batch_reconciliation_reviews')
                    && DB::table('lot_batch_reconciliation_reviews')->where('admin_user_id', $user->id)->exists()) {
                    throw ValidationException::withMessages([
                        'password' => 'This account is the administrator of record for reconciliation decisions and cannot be deleted. Use the approved account deactivation process to preserve audit attribution.',
                    ]);
                }

                $user->tokens()->delete();
                $user->delete();
            });
        } catch (QueryException $exception) {
            // A restrictive foreign key is the database-level backstop for
            // any dependent records that were not known to this action.
            throw ValidationException::withMessages([
                'password' => 'This account is referenced by protected business history and cannot be deleted. Use the approved account deactivation process instead.',
            ]);
        }

        $user->deleteProfilePhoto();
    }
}
