<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Decimal kilogram arithmetic at the application's persisted 0.01 kg scale.
 */
final class WeightMath
{
    public static function toHundredths(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $decimal = is_float($value) ? number_format($value, 6, '.', '') : trim((string) $value);

        if (! preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $decimal, $matches)) {
            // Laravel's numeric rule permits exponent notation. Normalize that
            // uncommon input to the storage precision before parsing it.
            if (! is_numeric($decimal)) {
                throw new InvalidArgumentException('Weight must be a decimal number.');
            }

            $decimal = number_format((float) $decimal, 2, '.', '');
            preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $decimal, $matches);
        }

        $sign = ($matches[1] ?? '') === '-' ? -1 : 1;
        $whole = (int) ($matches[2] ?? 0);
        $fraction = str_pad($matches[3] ?? '', 3, '0');
        $hundredths = ($whole * 100) + (int) substr($fraction, 0, 2);

        if ((int) ($fraction[2] ?? '0') >= 5) {
            $hundredths++;
        }

        return $sign * $hundredths;
    }

    public static function fromHundredths(int $value): string
    {
        $sign = $value < 0 ? '-' : '';
        $absolute = abs($value);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
