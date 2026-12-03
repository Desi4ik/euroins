<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class ExchangeRateUnavailable extends DomainException
{
    public function __construct(string $message = 'Не удалось получить курс валюты.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'exchange_rate_unavailable', 502, $previous);
    }
}
