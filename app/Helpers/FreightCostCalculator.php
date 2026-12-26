<?php

namespace App\Helpers;

class FreightCostCalculator
{
    /**
     * Compute the freight + insurance breakdown and estimated CIF landed
     * cost for a shipment. Pure math — no database or network access,
     * and nothing computed here is persisted anywhere.
     *
     * @param  array{weight_mt: float, cargo_value: float, freight_rate: float, insurance_rate: float, inland_haulage: float, thc_docs: float}  $inputs
     * @return array{weight_kg: float, ocean_freight: float, insurance: float, total_freight: float, landed_cost: float, per_kg: float}
     */
    public static function calculate(array $inputs): array
    {
        $weightKg = (float) ($inputs['weight_mt'] ?? 0) * 1000;
        $oceanFreight = $weightKg * (float) ($inputs['freight_rate'] ?? 0);
        $insurance = (float) ($inputs['cargo_value'] ?? 0) * ((float) ($inputs['insurance_rate'] ?? 0) / 100);
        $totalFreight = (float) ($inputs['inland_haulage'] ?? 0) + $oceanFreight + (float) ($inputs['thc_docs'] ?? 0) + $insurance;
        $landedCost = (float) ($inputs['cargo_value'] ?? 0) + $totalFreight;
        $perKg = $weightKg > 0 ? $totalFreight / $weightKg : 0;

        return [
            'weight_kg' => $weightKg,
            'ocean_freight' => round($oceanFreight, 2),
            'insurance' => round($insurance, 2),
            'total_freight' => round($totalFreight, 2),
            'landed_cost' => round($landedCost, 2),
            'per_kg' => round($perKg, 4),
        ];
    }
}
