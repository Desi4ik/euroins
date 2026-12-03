<?php

declare(strict_types=1);

namespace App\Domain\Money;

/**
 * Десятичное число фиксированной точности, хранится целым.
 * Точность 8 закрывает коэффициенты и сырой курс ЦБ до округления по контракту.
 */
final readonly class ScaledDecimal
{
    public const int SCALE = 8;
    private const int FACTOR = 100_000_000;

    private function __construct(private int $scaled)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if (!preg_match('/^(?<sign>-)?(?<int>\d+)(?:\.(?<frac>\d{1,8}))?$/', $value, $matches)) {
            throw new \InvalidArgumentException(sprintf('Некорректное десятичное число "%s".', $value));
        }

        $integer = (int) $matches['int'];
        if ($integer > intdiv(PHP_INT_MAX, self::FACTOR)) {
            throw new \InvalidArgumentException(sprintf('Число "%s" слишком велико.', $value));
        }

        $fraction = str_pad($matches['frac'] ?? '', self::SCALE, '0', STR_PAD_RIGHT);
        $scaled = $integer * self::FACTOR + (int) $fraction;
        if (($matches['sign'] ?? '') === '-') {
            $scaled = -$scaled;
        }

        return new self($scaled);
    }

    public function add(self $other): self
    {
        return new self($this->scaled + $other->scaled);
    }

    public function sub(self $other): self
    {
        return new self($this->scaled - $other->scaled);
    }

    public function mul(self $other): self
    {
        return new self(MinorUnitMath::mulDivRound($this->scaled, $other->scaled, self::FACTOR));
    }

    public function div(self $divisor): self
    {
        if ($divisor->scaled === 0) {
            throw new \InvalidArgumentException('Деление на ноль в формуле стоимости страховки.');
        }

        $denominator = abs($divisor->scaled);
        $result = MinorUnitMath::mulDivRound($this->scaled, self::FACTOR, $denominator);

        return new self($divisor->scaled < 0 ? -$result : $result);
    }

    public function mulInt(int $value): self
    {
        if ($value < 0) {
            throw new \InvalidArgumentException('Множитель не может быть отрицательным.');
        }

        if ($value !== 0 && $this->scaled > intdiv(PHP_INT_MAX, $value)) {
            throw new \OverflowException('Переполнение при умножении коэффициента.');
        }

        return new self($this->scaled * $value);
    }

    public function divInt(int $divisor): self
    {
        if ($divisor <= 0) {
            throw new \InvalidArgumentException('Делитель должен быть положительным.');
        }

        return new self(MinorUnitMath::mulDivRound($this->scaled, 1, $divisor));
    }

    public function round(int $scale): self
    {
        if ($scale < 0 || $scale > self::SCALE) {
            throw new \InvalidArgumentException('Некорректная точность округления.');
        }

        if ($scale === self::SCALE) {
            return $this;
        }

        $step = 10 ** (self::SCALE - $scale);
        $rounded = MinorUnitMath::mulDivRound($this->scaled, 1, $step) * $step;

        return new self($rounded);
    }

    public function toMinorUnits(int $exponent): int
    {
        if ($exponent < 0 || $exponent > self::SCALE) {
            throw new \InvalidArgumentException('Некорректная разрядность минорных единиц.');
        }

        return MinorUnitMath::mulDivRound($this->scaled, 10 ** $exponent, self::FACTOR);
    }

    public function isPositive(): bool
    {
        return $this->scaled > 0;
    }

    /**
     * Десятичный текст без float, хвостовые нули убраны.
     */
    public function toDecimalString(): string
    {
        $negative = $this->scaled < 0;
        $scaled = abs($this->scaled);
        $integer = intdiv($scaled, self::FACTOR);
        $fraction = str_pad((string) ($scaled % self::FACTOR), self::SCALE, '0', STR_PAD_LEFT);
        $fraction = rtrim($fraction, '0');
        $text = $fraction === '' ? (string) $integer : $integer.'.'.$fraction;

        return $negative ? '-'.$text : $text;
    }
}
