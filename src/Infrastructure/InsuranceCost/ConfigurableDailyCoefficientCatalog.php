<?php

declare(strict_types=1);

namespace App\Infrastructure\InsuranceCost;

use App\Domain\Exception\UnsupportedInsuredSum;
use App\Domain\InsuranceCost\DailyCoefficientCatalog;
use App\Domain\InsuranceCost\InsuranceCostConfig;
use App\Domain\InsuranceCost\InsuredSum;
use App\Domain\Money\ScaledDecimal;

final readonly class ConfigurableDailyCoefficientCatalog implements DailyCoefficientCatalog
{
    /** @var array<int, ScaledDecimal> */
    private array $coefficients;

    public function __construct(InsuranceCostConfig $config)
    {
        $normalized = [];
        foreach ($config->dailyCoefficients as $sum => $coefficient) {
            $decimal = ScaledDecimal::fromString($coefficient);
            if (!$decimal->isPositive()) {
                throw new \InvalidArgumentException(sprintf('Коэффициент для суммы %s должен быть положительным.', $sum));
            }
            $normalized[$sum] = $decimal;
        }

        if ($normalized === []) {
            throw new \InvalidArgumentException('Не задан ни один коэффициент дня.');
        }

        $this->coefficients = $normalized;
    }

    public function forInsuredSum(InsuredSum $insuredSum): ScaledDecimal
    {
        if (!isset($this->coefficients[$insuredSum->amount])) {
            throw new UnsupportedInsuredSum($insuredSum->amount, array_keys($this->coefficients));
        }

        return $this->coefficients[$insuredSum->amount];
    }
}
