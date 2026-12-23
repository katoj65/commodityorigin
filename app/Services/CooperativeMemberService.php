<?php

namespace App\Services;

use App\Models\Cooperative;
use App\Models\CooperativeMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CooperativeMemberService
{
    /**
     * Create a membership while serializing additions for the same
     * cooperative so normalized identity checks cannot race each other.
     * Existing memberships in other cooperatives remain valid.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(Cooperative $cooperative, array $attributes, User $actor): CooperativeMember
    {
        return DB::transaction(function () use ($cooperative, $attributes, $actor): CooperativeMember {
            Cooperative::query()->lockForUpdate()->findOrFail($cooperative->id);

            $duplicate = CooperativeMember::query()
                ->where('cooperative_id', $cooperative->id)
                ->get([
                    'id', 'farmer_id', 'member_type', 'first_name', 'middle_name', 'last_name',
                    'telephone', 'national_id', 'business_registration_number',
                ])
                ->first(fn (CooperativeMember $member) => $this->sameIdentity($member, $attributes));

            if ($duplicate) {
                $field = ! empty($attributes['national_id']) ? 'national_id'
                    : (! empty($attributes['business_registration_number']) ? 'business_registration_number' : 'tel');

                throw ValidationException::withMessages([
                    $field => 'This person or business is already registered as a member of this cooperative.',
                ]);
            }

            $member = CooperativeMember::query()->create([
                ...$attributes,
                'membership_date' => now()->toDateString(),
                'membership_status' => 'active',
                'cooperative_id' => $cooperative->id,
                'created_by_user_id' => $actor->id,
            ]);

            $member->forceFill([
                'member_number' => sprintf('COOPM-%08d', $member->id),
            ])->save();

            return $member;
        });
    }

    /** @param array<string, mixed> $attributes */
    private function sameIdentity(CooperativeMember $existing, array $attributes): bool
    {
        if (! empty($attributes['farmer_id']) && (int) $existing->farmer_id === (int) $attributes['farmer_id']) {
            return true;
        }

        if ($this->normalizeIdentifier($attributes['national_id'] ?? null) !== ''
            && $this->normalizeIdentifier($attributes['national_id'] ?? null) === $this->normalizeIdentifier($existing->national_id)) {
            return true;
        }

        if ($this->normalizeIdentifier($attributes['business_registration_number'] ?? null) !== ''
            && $this->normalizeIdentifier($attributes['business_registration_number'] ?? null) === $this->normalizeIdentifier($existing->business_registration_number)) {
            return true;
        }

        $incomingName = $this->normalizeIdentifier(implode(' ', array_filter([
            $attributes['first_name'] ?? null,
            $attributes['middle_name'] ?? null,
            $attributes['last_name'] ?? null,
        ])));
        $existingName = $this->normalizeIdentifier(implode(' ', array_filter([
            $existing->first_name,
            $existing->middle_name,
            $existing->last_name,
        ])));
        $incomingPhone = $this->normalizePhone($attributes['telephone'] ?? null);

        return $incomingName !== ''
            && $incomingPhone !== ''
            && $incomingName === $existingName
            && $incomingPhone === $this->normalizePhone($existing->telephone);
    }

    private function normalizeIdentifier(?string $value): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]/i', '', trim((string) $value)) ?? '');
    }

    private function normalizePhone(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }
}
