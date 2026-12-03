<?php

declare(strict_types=1);

namespace App\Infrastructure\Cbr;

use App\Domain\Money\Currency;
use App\Domain\Money\ExchangeRate;
use App\Domain\InsuranceCost\ExchangeRateProvider;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * ЦБ публикует один курс на московскую дату. Кэш до конца этих суток убирает
 * исходящий HTTP с каждого расчёта. Неудачный запрос не кэшируется: по заданию
 * в этом случае нужен ответ 5xx.
 */
#[AsAlias(ExchangeRateProvider::class)]
final readonly class CachingExchangeRateProvider implements ExchangeRateProvider
{
    public function __construct(
        private CbrExchangeRateProvider $inner,
        private CacheInterface $cache,
    ) {
    }

    public function forCurrency(Currency $currency, \DateTimeImmutable $on): ExchangeRate
    {
        $on = $on->setTimezone(new \DateTimeZone('Europe/Moscow'));
        $key = sprintf('cbr.rate.%s.%s', $currency->code, $on->format('Y-m-d'));

        /** @var array{base: string, quote: string, scaled: int, asOf: string} $payload */
        $payload = $this->cache->get($key, function (ItemInterface $item) use ($currency, $on): array {
            $item->expiresAt($on->setTime(23, 59, 59));
            $rate = $this->inner->forCurrency($currency, $on);

            return [
                'base' => $rate->base->code,
                'quote' => $rate->quote->code,
                'scaled' => $rate->scaled(),
                'asOf' => $on->format('Y-m-d'),
            ];
        });

        return new ExchangeRate(
            new Currency($payload['base']),
            new Currency($payload['quote']),
            $payload['scaled'],
            new \DateTimeImmutable($payload['asOf'], new \DateTimeZone('Europe/Moscow')),
        );
    }
}
