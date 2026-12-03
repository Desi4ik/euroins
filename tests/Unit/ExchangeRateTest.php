<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;
use App\Domain\Money\Money;
use PHPUnit\Framework\TestCase;

final class ExchangeRateTest extends TestCase
{
    public function testSampleConversionUsesMinorUnits(): void
    {
        $rate = ExchangeRate::fromDecimal(
            new Currency('EUR'),
            new Currency('RUB'),
            '80',
            new \DateTimeImmutable('2025-10-01'),
        );
        $rubles = $rate->convert(new Money(180, new Currency('EUR')));

        self::assertSame('80.0000', $rate->toDecimalString());
        self::assertSame(14400, $rubles->minor);
        self::assertSame('144.00', $rubles->toDecimalString());
    }

    public function testRoundsTheProductHalfUp(): void
    {
        $rate = ExchangeRate::fromDecimal(
            new Currency('EUR'),
            new Currency('RUB'),
            '80.1234',
            new \DateTimeImmutable('2025-10-01'),
        );
        $rubles = $rate->convert(new Money(180, new Currency('EUR')));

        self::assertSame('144.22', $rubles->toDecimalString());
    }

    public function testHalfAKopeckRoundsAwayFromZero(): void
    {
        $rate = new ExchangeRate(
            new Currency('EUR'),
            new Currency('RUB'),
            5000,
            new \DateTimeImmutable('2025-10-01'),
        );

        self::assertSame(1, $rate->convert(new Money(1, new Currency('EUR')))->minor);
    }
}
