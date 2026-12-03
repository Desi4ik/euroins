<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;

interface ExchangeRateProvider
{
    public function forCurrency(Currency $currency, \DateTimeImmutable $on): ExchangeRate;
}
