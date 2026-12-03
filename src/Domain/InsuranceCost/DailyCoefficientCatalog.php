<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\ScaledDecimal;

interface DailyCoefficientCatalog
{
    public function forInsuredSum(InsuredSum $insuredSum): ScaledDecimal;
}
