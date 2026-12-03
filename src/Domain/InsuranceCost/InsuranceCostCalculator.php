<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;
use App\Domain\Money\Money;
use App\Domain\Money\ScaledDecimal;

final readonly class InsuranceCostCalculator
{
    private const array INPUTS = ['dailyCoefficient', 'days', 'insuredSum', 'exchangeRate'];

    /** @var array<string, ScaledDecimal> */
    private array $parameters;

    public function __construct(
        private DailyCoefficientCatalog $coefficients,
        private InsuranceCostConfig $config,
    ) {
        $parameters = [];
        foreach ($config->parameters as $name => $value) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException(sprintf('Некорректное имя параметра формулы "%s".', $name));
            }
            if (in_array($name, [...self::INPUTS, 'cost'], true)) {
                throw new \InvalidArgumentException(sprintf('Имя параметра формулы зарезервировано: %s.', $name));
            }
            $parameters[$name] = ScaledDecimal::fromString($value);
        }

        $known = [...array_keys($parameters), ...self::INPUTS];
        CostExpression::assertKnown($config->currencyFormula, $known);
        CostExpression::assertKnown($config->rubFormula, [...$known, 'cost']);
        $this->parameters = $parameters;
    }

    public function calculate(InsuranceCostContext $context, ExchangeRate $rate): InsuranceCostQuote
    {
        $daily = $this->coefficients->forInsuredSum($context->insuredSum);
        $variables = $this->parameters + [
            'dailyCoefficient' => $daily,
            'days' => ScaledDecimal::fromString((string) $context->trip->days()),
            'insuredSum' => ScaledDecimal::fromString((string) $context->insuredSum->amount),
            'exchangeRate' => ScaledDecimal::fromString($rate->toDecimalString()),
        ];

        $cost = $this->money(CostExpression::evaluate($this->config->currencyFormula, $variables), $context->currency);
        $variables['cost'] = ScaledDecimal::fromString($cost->toDecimalString());
        $costRub = $this->money(CostExpression::evaluate($this->config->rubFormula, $variables), new Currency('RUB'));

        return new InsuranceCostQuote(
            $cost,
            $costRub,
            $context->trip->days(),
            $daily,
            $rate,
            $context->insuredSum,
        );
    }

    private function money(ScaledDecimal $amount, Currency $currency): Money
    {
        $minor = $amount->round(2)->toMinorUnits(2);
        if ($minor < 0) {
            throw new \LogicException('Формула стоимости страховки вернула отрицательную сумму.');
        }

        return new Money($minor, $currency);
    }
}
