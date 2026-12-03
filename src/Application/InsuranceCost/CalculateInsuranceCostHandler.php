<?php

declare(strict_types=1);

namespace App\Application\InsuranceCost;

use App\Domain\InsuranceCost\DailyCoefficientCatalog;
use App\Domain\InsuranceCost\ExchangeRateProvider;
use App\Domain\InsuranceCost\InsuranceCostCalculator;
use App\Domain\InsuranceCost\InsuranceCostContext;
use App\Domain\InsuranceCost\InsuranceCostQuote;
use App\Domain\InsuranceCost\InsuranceProductPolicy;
use App\Domain\InsuranceCost\InsuredSum;
use App\Domain\InsuranceCost\TripPeriod;
use Psr\Clock\ClockInterface;

final readonly class CalculateInsuranceCostHandler
{
    public function __construct(
        private InsuranceProductPolicy $policy,
        private DailyCoefficientCatalog $coefficients,
        private InsuranceCostCalculator $calculator,
        private ExchangeRateProvider $rates,
        private ClockInterface $clock,
    ) {
    }

    public function handle(CalculateInsuranceCost $query): InsuranceCostQuote
    {
        $trip = TripPeriod::between($query->startDate, $query->endDate);
        $insuredSum = new InsuredSum($query->insuredSum);
        $currency = $this->policy->requireCurrency($query->currency);
        // Неизвестные сумма и валюта отсекаются до запроса курса.
        $this->coefficients->forInsuredSum($insuredSum);

        $today = $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Moscow'));
        $rate = $this->rates->forCurrency($currency, $today);

        return $this->calculator->calculate(new InsuranceCostContext($trip, $insuredSum, $currency), $rate);
    }
}
