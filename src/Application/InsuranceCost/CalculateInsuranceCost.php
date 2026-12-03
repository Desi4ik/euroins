<?php

declare(strict_types=1);

namespace App\Application\InsuranceCost;

final readonly class CalculateInsuranceCost
{
    public function __construct(
        public int $insuredSum,
        public string $startDate,
        public string $endDate,
        public string $currency,
    ) {
    }
}
