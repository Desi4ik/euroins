<?php

declare(strict_types=1);

namespace App\Domain\Money;

/**
 * Целое округление как PHP round() с PHP_ROUND_HALF_UP для положительных сумм.
 * В задании указан round(), а деньги через float не проходят.
 */
final class MinorUnitMath
{
    public static function mulDivRound(int $factorA, int $factorB, int $divisor): int
    {
        if ($divisor <= 0) {
            throw new \InvalidArgumentException('Делитель должен быть положительным.');
        }

        $negative = ($factorA < 0) xor ($factorB < 0);
        $factorA = abs($factorA);
        $factorB = abs($factorB);

        if ($factorB !== 0 && $factorA > intdiv(PHP_INT_MAX, $factorB)) {
            throw new \OverflowException('Переполнение при умножении денежных величин.');
        }

        $product = $factorA * $factorB;
        $half = intdiv($divisor, 2);
        if ($product > PHP_INT_MAX - $half) {
            throw new \OverflowException('Переполнение при округлении денежной величины.');
        }

        $result = intdiv($product + $half, $divisor);

        return $negative ? -$result : $result;
    }
}
