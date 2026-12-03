<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\InsuranceCost\CostExpression;
use App\Domain\Money\ScaledDecimal;
use PHPUnit\Framework\TestCase;

final class CostExpressionTest extends TestCase
{
    public function testMultipliesCoefficientByDays(): void
    {
        $value = CostExpression::evaluate('dailyCoefficient * days', [
            'dailyCoefficient' => ScaledDecimal::fromString('0.6'),
            'days' => ScaledDecimal::fromString('3'),
        ]);

        self::assertSame('1.8', $value->toDecimalString());
    }

    public function testFormulaTextChangesTheResult(): void
    {
        $variables = [
            'dailyCoefficient' => ScaledDecimal::fromString('0.6'),
            'days' => ScaledDecimal::fromString('3'),
            'season' => ScaledDecimal::fromString('1.15'),
        ];

        $value = CostExpression::evaluate('(dailyCoefficient + 0.1) * days * season', $variables);

        self::assertSame('2.415', $value->toDecimalString());
    }

    public function testUnknownNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CostExpression::evaluate('dailyCoefficient * tax', [
            'dailyCoefficient' => ScaledDecimal::fromString('0.6'),
        ]);
    }
}
