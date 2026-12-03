<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Exception\UnsupportedCurrency;
use App\Domain\Money\Currency;

final readonly class InsuranceProductPolicy
{
    public function __construct(private InsuranceCostConfig $config)
    {
        foreach ($config->currencies as $currency) {
            if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                throw new \InvalidArgumentException('Список валют продукта задан некорректно.');
            }
        }
    }

    public function requireCurrency(string $code): Currency
    {
        $code = strtoupper($code);
        if (!in_array($code, $this->config->currencies, true)) {
            throw new UnsupportedCurrency($code, $this->config->currencies);
        }

        return new Currency($code);
    }
}
