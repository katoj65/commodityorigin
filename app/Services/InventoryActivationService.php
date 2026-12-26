<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class InventoryActivationService
{
    public function __construct(private readonly InventoryActivationCodeGenerator $codes)
    {
    }

    /** @return array{inventory: Inventory, code: ?string} */
    public function ensurePendingActivation(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $inventory = Inventory::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['status' => Inventory::STATUS_PENDING_ACTIVATION],
            );

            $inventory = Inventory::query()->whereKey($inventory->id)->lockForUpdate()->firstOrFail();

            if ($inventory->isActive()) {
                return ['inventory' => $inventory, 'code' => null];
            }

            if (
                $inventory->status === Inventory::STATUS_PENDING_ACTIVATION
                && $inventory->activation_code_hash
                && $inventory->activation_code_expires_at?->isFuture()
            ) {
                return ['inventory' => $inventory, 'code' => null];
            }

            $code = $this->codes->generate();

            $inventory->forceFill([
                'status' => Inventory::STATUS_PENDING_ACTIVATION,
                'activation_code_hash' => Hash::make($code),
                'activation_code_expires_at' => now()->addHour(),
                'activation_attempts' => 0,
            ])->save();

            return ['inventory' => $inventory, 'code' => $code];
        });
    }

    public function verifyCode(User $user, string $code): Inventory
    {
        [$inventory, $invalidCode] = DB::transaction(function () use ($user, $code): array {
            $inventory = Inventory::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $inventory || $inventory->status !== Inventory::STATUS_PENDING_ACTIVATION) {
                throw ValidationException::withMessages(['code' => 'There is no pending inventory activation for this account.']);
            }

            if (! $inventory->activation_code_hash || ! $inventory->activation_code_expires_at || ! $inventory->activation_code_expires_at->isFuture()) {
                throw ValidationException::withMessages(['code' => 'This activation code has expired. Reopen the Inventory page to receive a replacement code.']);
            }

            if ($inventory->activation_attempts >= 5) {
                throw ValidationException::withMessages(['code' => 'Too many incorrect attempts. Wait for this code to expire, then reopen the Inventory page.']);
            }

            if (! Hash::check($code, $inventory->activation_code_hash)) {
                $inventory->increment('activation_attempts');

                return [$inventory, true];
            }

            $inventory->forceFill([
                'status' => Inventory::STATUS_ACTIVE,
                'activated_at' => now(),
                'activation_code_hash' => null,
                'activation_code_expires_at' => null,
                'activation_attempts' => 0,
            ])->save();

            return [$inventory, false];
        });

        if ($invalidCode) {
            throw ValidationException::withMessages(['code' => 'The activation code is incorrect.']);
        }

        return $inventory;
    }
}
