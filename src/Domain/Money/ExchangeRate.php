<?php

declare(strict_types=1);

namespace App\Domain\Money;

final readonly class ExchangeRate
{
    public function __construct(
        public Currency $base,
        public Currency $quote,
        private int $scaledBy10000,
        public \DateTimeImmutable $asOf,
    ) {
        if ($scaledBy10000 <= 0) {
            throw new \InvalidArgumentException('Курс валюты должен быть положительным.');
        }
    }

    public static function fromDecimal(Currency $base, Currency $quote, string $perUnit, \DateTimeImmutable $asOf): self
    {
        $scaled = ScaledDecimal::fromString($perUnit)->round(4)->toMinorUnits(4);

        return new self($base, $quote, $scaled, $asOf);
    }

    public function scaled(): int
    {
        return $this->scaledBy10000;
    }

    public function toDecimalString(): string
    {
        return intdiv($this->scaledBy10000, 10_000).'.'.str_pad((string) ($this->scaledBy10000 % 10_000), 4, '0', STR_PAD_LEFT);
    }

    public function convert(Money $money): Money
    {
        if ($money->currency->code !== $this->base->code) {
            throw new \LogicException('Валюта суммы не совпадает с базовой валютой курса.');
        }

        $quoteMinor = MinorUnitMath::mulDivRound($money->minor, $this->scaledBy10000, 10_000);

        return new Money($quoteMinor, $this->quote);
    }
}
