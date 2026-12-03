<?php

declare(strict_types=1);

namespace App\Application\InsuranceCost;

use App\Domain\InsuranceCost\InsuranceCostQuote;

final class InsuranceCostPresenter
{
    /**
     * Числа в JSON собираются из десятичного текста, чтобы в ответ не попал
     * шум двоичного float. У денег 2 знака, у курса 4.
     */
    public function json(InsuranceCostQuote $quote): string
    {
        return sprintf(
            '{"costInCurrency":%s,"costInRub":%s,"days":%d,"dailyCoefficient":%s,"exchangeRate":%s,"insuredSum":%d}',
            $quote->cost->toDecimalString(),
            $quote->costRub->toDecimalString(),
            $quote->days,
            $quote->dailyCoefficient->toDecimalString(),
            $quote->exchangeRate->toDecimalString(),
            $quote->insuredSum->amount,
        );
    }
}
