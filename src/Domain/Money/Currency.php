<?php

declare(strict_types=1);

namespace App\Domain\Money;

final readonly class Currency
{
    public function __construct(public string $code)
    {
        if (!preg_match('/^[A-Z]{3}$/', $code)) {
            throw new \InvalidArgumentException('Код валюты должен состоять из 3 заглавных латинских букв.');
        }
    }
}
