<?php

declare(strict_types=1);

namespace App\Infrastructure\Cbr;

use App\Domain\Exception\ExchangeRateUnavailable;
use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;
use App\Domain\InsuranceCost\ExchangeRateProvider;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class CbrExchangeRateProvider implements ExchangeRateProvider
{
    public function __construct(
        private HttpClientInterface $cbr,
        private CbrDailyRatesParser $parser,
        private LoggerInterface $logger,
    ) {
    }

    public function forCurrency(Currency $currency, \DateTimeImmutable $on): ExchangeRate
    {
        $on = $on->setTimezone(new \DateTimeZone('Europe/Moscow'));

        try {
            $response = $this->cbr->request('GET', 'XML_daily.asp', [
                'query' => ['date_req' => $on->format('d/m/Y')],
            ]);
            $status = $response->getStatusCode();
            if ($status >= 400) {
                throw new ExchangeRateUnavailable(sprintf('ЦБ вернул статус %d.', $status));
            }
            $content = $response->getContent();
        } catch (ExchangeRateUnavailable $exception) {
            $this->logger->error('Запрос курса ЦБ не удался.', ['exception' => $exception, 'currency' => $currency->code]);

            throw $exception;
        } catch (ExceptionInterface $exception) {
            $this->logger->error('Запрос курса ЦБ не удался.', ['exception' => $exception, 'currency' => $currency->code]);

            throw new ExchangeRateUnavailable('Не удалось получить курс валюты.', $exception);
        }

        try {
            $perUnit = $this->parser->ratePerUnit($content, $currency->code);
        } catch (\Throwable $exception) {
            $this->logger->error('Не удалось разобрать ответ ЦБ.', ['exception' => $exception, 'currency' => $currency->code]);

            throw new ExchangeRateUnavailable('Ответ ЦБ не содержит курс валюты.', $exception);
        }

        return ExchangeRate::fromDecimal($currency, new Currency('RUB'), $perUnit, $on);
    }
}
