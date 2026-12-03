<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Exception\InvalidInput;

final readonly class InsuredSum
{
    public function __construct(public int $amount)
    {
        if ($this->amount <= 0) {
            throw InvalidInput::because('invalid_insured_sum', 'Страховая сумма должна быть положительной.');
        }
    }
}
