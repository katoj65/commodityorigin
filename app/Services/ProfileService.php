<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    /**
     * Get a base query builder for profiles.
     */
    public function query(): Builder
    {
        return UserProfile::query();
    }

    /**
     * Get a user's extended profile, if they have one.
     */
    public function forUser(int $userId): ?UserProfile
    {
        return UserProfile::where('user_id', $userId)->first();
    }

    /**
     * Create a new extended profile for a user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): UserProfile
    {
        return UserProfile::create([...$data, 'user_id' => $user->id]);
    }

    /**
     * Update an existing extended profile.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(UserProfile $profile, array $data): UserProfile
    {
        $profile->update($data);

        return $profile;
    }

    /**
     * Delete a user's extended profile.
     */
    public function destroy(UserProfile $profile): void
    {
        $profile->delete();
    }

    /**
     * Create or update a user's extended profile in one call — used by the
     * profile form, which doesn't need to know whether one already exists.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(User $user, array $data): UserProfile
    {
        return UserProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            $data,
        );
    }

    /**
     * Save the user's trading capability without changing users.role, which
     * remains in use by existing system authorization and account flows.
     */
    public function selectTradingRole(User $user, string $role): User
    {
        return DB::transaction(function () use ($user, $role): User {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedUser->forceFill(['trade_role' => $role])->save();

            return $lockedUser->refresh();
        });
    }

    /** Store the personal/business profile choice independently of roles. */
    public function setAccountType(User $user, string $type): User
    {
        $user->forceFill(['profile_type' => $type])->save();

        return $user;
    }
}
