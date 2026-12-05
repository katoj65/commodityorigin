<?php

namespace App\Helpers;

use App\Models\Cooperative;
use App\Models\Farmer;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class FarmerImportHelper
{
    /** Required columns for a farmer row to be importable. */
    private const REQUIRED = ['first_name', 'last_name', 'tel'];

    /**
     * Import parsed spreadsheet rows into the farmers table.
     *
     * @param  array<int, array<string, mixed>>  $rows  Output of ExcelImportHelper::readRows()
     * @param  int  $userId  Importing user (used as the farmer's user_id when none given)
     * @return array{imported: int, errors: array<int, array{row: int, message: string}>}
     */
    public static function importRows(array $rows, int $userId): array
    {
        $imported = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // header is row 1

            $validation = Validator::make($row, [
                'first_name' => ['required', 'string', 'max:255'],
                'last_name'  => ['required', 'string', 'max:255'],
                'tel'        => ['required', 'string', 'max:50'],
                'email'      => ['nullable', 'email', 'max:255', 'unique:farmers,email'],
                'national_id'=> ['nullable', 'string', 'max:50', 'unique:farmers,national_id'],
                'gender'     => ['nullable', 'string', 'max:20', 'in:male,female,other'],
            ]);

            if ($validation->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode('; ', $validation->errors()->all()),
                ];
                continue;
            }

            $cooperativeId = null;
            if (! empty($row['cooperative'])) {
                $coop = Cooperative::query()
                    ->where('name', 'LIKE', '%'.$row['cooperative'].'%')
                    ->first();
                if ($coop) {
                    $cooperativeId = $coop->id;
                }
            }

            $data = [
                'user_id'             => $row['user_id'] ?? $userId,
                'cooperative_id'      => $cooperativeId,
                'farmer_number'       => $row['farmer_number'] ?? null,
                'first_name'          => $row['first_name'],
                'middle_name'         => $row['middle_name'] ?? null,
                'last_name'           => $row['last_name'],
                'gender'              => $row['gender'] ?? null,
                'date_of_birth'       => $row['date_of_birth'] ?? null,
                'tel'                 => $row['tel'],
                'email'               => $row['email'] ?? null,
                'country'             => $row['country'] ?? 'Uganda',
                'region'              => $row['region'] ?? null,
                'district'            => $row['district'] ?? null,
                'county'              => $row['county'] ?? null,
                'subcounty'           => $row['subcounty'] ?? null,
                'parish'              => $row['parish'] ?? null,
                'village'             => $row['village'] ?? null,
                'national_id'         => $row['national_id'] ?? null,
                'status'              => 'active',
                'verification_status' => 'pending',
            ];

            try {
                (new \App\Services\FarmerService())->create($data);
                $imported++;
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => $e->getMessage() ?: 'Could not create farmer record.',
                ];
            }
        }

        return compact('imported', 'errors');
    }
}
