<?php

namespace Tests\Unit;

use App\Support\WeightMath;
use PHPUnit\Framework\TestCase;

class WeightMathTest extends TestCase
{
    public function test_weight_math_compares_at_persisted_hundredth_precision(): void
    {
        self::assertSame(10000, WeightMath::toHundredths('100.00'));
        self::assertSame(9999, WeightMath::toHundredths('99.99'));
        self::assertSame(10001, WeightMath::toHundredths('100.005'));
        self::assertSame('100.00', WeightMath::fromHundredths(10000));
    }

    public function test_weight_math_normalizes_rounding_carry_and_trailing_zeroes(): void
    {
        self::assertSame(100, WeightMath::toHundredths('0.999'));
        self::assertSame(100, WeightMath::toHundredths('1'));
        self::assertSame('0.01', WeightMath::fromHundredths(1));
    }
}
