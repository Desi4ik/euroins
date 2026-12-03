<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class UnsupportedCurrency extends DomainException
{
    /**
     * @param list<string> $allowed
     */
    public function __construct(string $code, array $allowed)
    {
        parent::__construct(
            sprintf('Валюта %s не поддерживается. Доступны: %s.', $code, implode(', ', $allowed)),
            'unsupported_currency',
            422,
        );
    }
}
