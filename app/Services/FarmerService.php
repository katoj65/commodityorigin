<?php

namespace App\Services;

use App\Models\Farmer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FarmerService
{
    /**
     * Get every farmer, newest first.
     *
     * @return Collection<int, Farmer>
     */
    public function all(): Collection
    {
        return Farmer::query()->with('cooperative')->latest()->get();
    }

    /**
     * Register a new farmer. A farmer_number is generated automatically
     * when the caller didn't already supply one.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $administratorId): Farmer
    {
        return DB::transaction(function () use ($data, $administratorId): Farmer {
            $data['farmer_number'] ??= $this->generateFarmerNumber();
            $farmer = Farmer::query()->create($data);
            $farmer->registration()->create(['admin_user_id' => $administratorId]);

            return $farmer;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Farmer $farmer, array $data): Farmer
    {
        $farmer->update($data);

        return $farmer;
    }

    public function delete(Farmer $farmer): void
    {
        $farmer->delete();
    }

    /**
     * FMR-2026-A1B2C3 — same do-while uniqueness pattern OrderService
     * uses for order_number.
     */
    public function generateFarmerNumber(): string
    {
        do {
            $candidate = 'FMR-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Farmer::query()->where('farmer_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Find likely matches for the administrator to review before creating a
     * second farmer record. Contact details are compared in normalized form;
     * the result includes only the minimum identity needed for that review.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function possibleDuplicates(array $criteria): array
    {
        $nationalId = $this->normalizeNationalId($criteria['national_id'] ?? null);
        $email = strtolower(trim((string) ($criteria['email'] ?? '')));
        $phoneVariants = $this->normalizePhoneVariants((string) ($criteria['tel'] ?? ''));
        $firstName = mb_strtolower(trim((string) ($criteria['first_name'] ?? '')));
        $lastName = mb_strtolower(trim((string) ($criteria['last_name'] ?? '')));
        $district = mb_strtolower(trim((string) ($criteria['district'] ?? '')));

        $hasStrongMatchCriteria = $nationalId !== '' || $email !== '' || $phoneVariants !== [];
        $hasNameAndLocation = $firstName !== '' && $lastName !== '' && $district !== '';

        if (! $hasStrongMatchCriteria && ! $hasNameAndLocation) {
            return [];
        }

        $matches = Farmer::query()
            ->with('cooperative:id,name')
            ->where(function (Builder $query) use ($nationalId, $email, $phoneVariants, $hasNameAndLocation, $firstName, $lastName, $district): void {
                if ($nationalId !== '') {
                    $query->orWhereRaw(
                        "LOWER(REPLACE(REPLACE(TRIM(national_id), ' ', ''), '-', '')) = ?",
                        [$nationalId]
                    );
                }

                if ($email !== '') {
                    $query->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                }

                if ($phoneVariants !== []) {
                    $normalizedPhoneSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(tel), ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '')";
                    $query->orWhereIn(DB::raw($normalizedPhoneSql), $phoneVariants);
                }

                if ($hasNameAndLocation) {
                    $query->orWhere(function (Builder $nameQuery) use ($firstName, $lastName, $district): void {
                        $nameQuery
                            ->whereRaw('LOWER(TRIM(first_name)) = ?', [$firstName])
                            ->whereRaw('LOWER(TRIM(last_name)) = ?', [$lastName])
                            ->whereRaw('LOWER(TRIM(district)) = ?', [$district]);
                    });
                }
            })
            ->latest('id')
            ->limit(5)
            ->get(['id', 'farmer_number', 'first_name', 'middle_name', 'last_name', 'district', 'cooperative_id', 'national_id', 'tel', 'email']);

        return $matches->map(function (Farmer $farmer) use ($nationalId, $email, $phoneVariants, $firstName, $lastName, $district): array {
            $reasons = [];

            if ($nationalId !== '' && $this->normalizeNationalId($farmer->national_id) === $nationalId) {
                $reasons[] = 'National ID';
            }

            if ($email !== '' && strtolower(trim((string) $farmer->email)) === $email) {
                $reasons[] = 'Email';
            }

            $existingPhoneVariants = $this->normalizePhoneVariants((string) $farmer->tel);
            if (array_intersect($phoneVariants, $existingPhoneVariants) !== []) {
                $reasons[] = 'Phone number';
            }

            if (
                $firstName !== ''
                && $lastName !== ''
                && $district !== ''
                && mb_strtolower(trim($farmer->first_name)) === $firstName
                && mb_strtolower(trim($farmer->last_name)) === $lastName
                && mb_strtolower(trim($farmer->district)) === $district
            ) {
                $reasons[] = 'Name and district';
            }

            return [
                'id' => $farmer->id,
                'farmer_number' => $farmer->farmer_number,
                'full_name' => trim(collect([$farmer->first_name, $farmer->middle_name, $farmer->last_name])->filter()->implode(' ')),
                'district' => $farmer->district,
                'cooperative' => $farmer->cooperative?->name,
                'match_reasons' => $reasons,
            ];
        })->all();
    }

    private function normalizeNationalId(?string $value): string
    {
        return (string) preg_replace('/[\s-]+/', '', mb_strtolower(trim((string) $value)));
    }

    /**
     * Normalize formatting and the common Ugandan local/international
     * mobile-number forms, e.g. 0700 123 456 and +256 700 123 456.
     *
     * @return array<int, string>
     */
    private function normalizePhoneVariants(string $value): array
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        if (strlen($digits) < 7) {
            return [];
        }

        $variants = [$digits];

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            $variants[] = '256'.substr($digits, 1);
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '256')) {
            $variants[] = '0'.substr($digits, 3);
        }

        return array_values(array_unique($variants));
    }
}
