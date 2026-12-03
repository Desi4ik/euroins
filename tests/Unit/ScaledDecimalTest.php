<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Money\ScaledDecimal;
use PHPUnit\Framework\TestCase;

final class ScaledDecimalTest extends TestCase
{
    public function testParsesAndTrimsTrailingZeros(): void
    {
        self::assertSame('0.6', ScaledDecimal::fromString('0.6')->toDecimalString());
        self::assertSame('80.1234', ScaledDecimal::fromString('80.1234')->toDecimalString());
    }

    public function testRoundsHalfUpAtTheMoneyScale(): void
    {
        self::assertSame(180, ScaledDecimal::fromString('0.6')->mulInt(3)->toMinorUnits(2));
        self::assertSame(63, ScaledDecimal::fromString('0.625')->toMinorUnits(2));
        self::assertSame(101, ScaledDecimal::fromString('1.005')->toMinorUnits(2));
        self::assertSame(100, ScaledDecimal::fromString('1.004')->toMinorUnits(2));
    }

    public function testDividesANominal(): void
    {
        self::assertSame('8.012', ScaledDecimal::fromString('80.12')->divInt(10)->toDecimalString());
    }
}
