<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\ExchangeRate;
use App\Domain\Money\Money;
use App\Domain\Money\ScaledDecimal;

final readonly class InsuranceCostQuote
{
    public function __construct(
        public Money $cost,
        public Money $costRub,
        public int $days,
        public ScaledDecimal $dailyCoefficient,
        public ExchangeRate $exchangeRate,
        public InsuredSum $insuredSum,
    ) {
    }
}
