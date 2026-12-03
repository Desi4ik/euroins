<?php

declare(strict_types=1);

namespace App\Domain\Money;

/**
 * Сумма в минорных единицах: центы для EUR и USD, копейки для RUB.
 * У обеих экспонента 2, поэтому хватает одного целого типа.
 */
final readonly class Money
{
    public function __construct(
        public int $minor,
        public Currency $currency,
    ) {
    }

    public function toDecimalString(): string
    {
        $negative = $this->minor < 0;
        $minor = abs($this->minor);
        $text = intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);

        return $negative ? '-'.$text : $text;
    }
}
