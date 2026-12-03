<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\Currency;

final readonly class InsuranceCostContext
{
    public function __construct(
        public TripPeriod $trip,
        public InsuredSum $insuredSum,
        public Currency $currency,
    ) {
    }
}
