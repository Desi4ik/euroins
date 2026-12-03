<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class UnsupportedInsuredSum extends DomainException
{
    /**
     * @param list<int> $allowed
     */
    public function __construct(int $amount, array $allowed)
    {
        parent::__construct(
            sprintf('Страховая сумма %d не поддерживается. Доступны: %s.', $amount, implode(', ', $allowed)),
            'unsupported_insured_sum',
            422,
        );
    }
}
