<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\InsuranceCost\DailyCoefficientCatalog;
use App\Domain\InsuranceCost\InsuranceCostCalculator;
use App\Domain\InsuranceCost\InsuranceCostConfig;
use App\Domain\InsuranceCost\InsuranceCostContext;
use App\Domain\InsuranceCost\InsuredSum;
use App\Domain\InsuranceCost\TripPeriod;
use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;
use App\Domain\Money\ScaledDecimal;
use PHPUnit\Framework\TestCase;

final class InsuranceCostCalculatorTest extends TestCase
{
    public function testSpecificationExample(): void
    {
        $quote = $this->calculator('dailyCoefficient * days', 'cost * exchangeRate')->calculate(
            $this->context(),
            ExchangeRate::fromDecimal(new Currency('EUR'), new Currency('RUB'), '80', new \DateTimeImmutable('2025-10-01')),
        );

        self::assertSame('1.80', $quote->cost->toDecimalString());
        self::assertSame('144.00', $quote->costRub->toDecimalString());
        self::assertSame(3, $quote->days);
        self::assertSame('0.6', $quote->dailyCoefficient->toDecimalString());
    }

    public function testAnotherFormulaChangesBothAmounts(): void
    {
        $quote = $this->calculator('(dailyCoefficient + 0.1) * days', 'cost * exchangeRate')->calculate(
            $this->context(),
            ExchangeRate::fromDecimal(new Currency('EUR'), new Currency('RUB'), '80', new \DateTimeImmutable('2025-10-01')),
        );

        self::assertSame('2.10', $quote->cost->toDecimalString());
        self::assertSame('168.00', $quote->costRub->toDecimalString());
    }

    public function testNamedParameterEntersTheFormula(): void
    {
        $quote = $this->calculator('dailyCoefficient * days * season', 'cost * exchangeRate', ['season' => '2'])->calculate(
            $this->context(),
            ExchangeRate::fromDecimal(new Currency('EUR'), new Currency('RUB'), '80', new \DateTimeImmutable('2025-10-01')),
        );

        self::assertSame('3.60', $quote->cost->toDecimalString());
        self::assertSame('288.00', $quote->costRub->toDecimalString());
    }

    /**
     * @param array<string, string> $parameters
     */
    private function calculator(string $currencyFormula, string $rubFormula, array $parameters = []): InsuranceCostCalculator
    {
        return new InsuranceCostCalculator(
            new FixedCoefficientCatalog('0.6'),
            new InsuranceCostConfig(['EUR'], [30000 => '0.6'], $currencyFormula, $rubFormula, $parameters),
        );
    }

    private function context(): InsuranceCostContext
    {
        return new InsuranceCostContext(
            TripPeriod::between('2025-10-01', '2025-10-03'),
            new InsuredSum(30000),
            new Currency('EUR'),
        );
    }
}

final readonly class FixedCoefficientCatalog implements DailyCoefficientCatalog
{
    public function __construct(private string $coefficient)
    {
    }

    public function forInsuredSum(InsuredSum $insuredSum): ScaledDecimal
    {
        return ScaledDecimal::fromString($this->coefficient);
    }
}
