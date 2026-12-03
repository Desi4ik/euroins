<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

/**
 * Снимок config/insurance_cost.php. Один файл читает и ранний отказ,
 * и контейнер Symfony, чтобы правила не разъехались.
 */
final readonly class InsuranceCostConfig
{
    /**
     * @param list<string>             $currencies
     * @param array<int, string>       $dailyCoefficients
     * @param array<string, string>    $parameters
     */
    public function __construct(
        public array $currencies,
        public array $dailyCoefficients,
        public string $currencyFormula,
        public string $rubFormula,
        public array $parameters,
    ) {
    }

    public static function fromFile(?string $path = null): self
    {
        $path ??= dirname(__DIR__, 3).'/config/insurance_cost.php';
        /** @var mixed $data */
        $data = require $path;
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Файл стоимости страховки должен возвращать массив.');
        }

        $currencies = $data['currencies'] ?? null;
        $coefficients = $data['daily_coefficients'] ?? null;
        $currencyFormula = $data['currency_formula'] ?? null;
        $rubFormula = $data['rub_formula'] ?? null;
        $parameters = $data['parameters'] ?? [];

        if (!is_array($currencies) || !is_array($coefficients) || !is_string($currencyFormula) || !is_string($rubFormula) || !is_array($parameters)) {
            throw new \InvalidArgumentException('Файл стоимости страховки заполнен некорректно.');
        }

        $currencyList = [];
        foreach ($currencies as $currency) {
            if (!is_string($currency)) {
                throw new \InvalidArgumentException('Список валют продукта задан некорректно.');
            }
            $currencyList[] = $currency;
        }

        $coefficientMap = [];
        foreach ($coefficients as $sum => $coefficient) {
            if (!is_string($coefficient)) {
                throw new \InvalidArgumentException('Коэффициент дня задаётся десятичной строкой, без float.');
            }
            $coefficientMap[(int) $sum] = $coefficient;
        }

        $named = [];
        foreach ($parameters as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw new \InvalidArgumentException('Параметр формулы задаётся десятичной строкой, без float.');
            }
            $named[$name] = $value;
        }

        return new self($currencyList, $coefficientMap, $currencyFormula, $rubFormula, $named);
    }
}
