<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Money\ScaledDecimal;

/**
 * Арифметика формулы в целых десятичных, без float.
 * Текст формулы лежит в config/insurance_cost.php и меняется без правки PHP.
 * symfony/expression-language считает на float, поэтому здесь свой разбор:
 * числа, скобки и + - * /.
 */
final class CostExpression
{
    /**
     * @param array<string, ScaledDecimal> $variables
     */
    public static function evaluate(string $expression, array $variables): ScaledDecimal
    {
        $state = [
            'source' => $expression,
            'offset' => 0,
            'variables' => $variables,
        ];
        $value = self::parseExpression($state);
        self::skip($state);
        if ($state['offset'] !== strlen($state['source'])) {
            throw new \InvalidArgumentException('Некорректная формула стоимости страховки: '.$expression);
        }

        return $value;
    }

    /**
     * @param list<string> $allowed
     */
    public static function assertKnown(string $expression, array $allowed): void
    {
        $variables = [];
        foreach ($allowed as $name) {
            $variables[$name] = ScaledDecimal::fromString('1');
        }

        self::evaluate($expression, $variables);
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function parseExpression(array &$state): ScaledDecimal
    {
        $value = self::parseTerm($state);
        while (true) {
            self::skip($state);
            $operator = self::peek($state);
            if ($operator !== '+' && $operator !== '-') {
                return $value;
            }
            ++$state['offset'];
            $right = self::parseTerm($state);
            $value = $operator === '+' ? $value->add($right) : $value->sub($right);
        }
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function parseTerm(array &$state): ScaledDecimal
    {
        $value = self::parseFactor($state);
        while (true) {
            self::skip($state);
            $operator = self::peek($state);
            if ($operator !== '*' && $operator !== '/') {
                return $value;
            }
            ++$state['offset'];
            $right = self::parseFactor($state);
            $value = $operator === '*' ? $value->mul($right) : $value->div($right);
        }
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function parseFactor(array &$state): ScaledDecimal
    {
        self::skip($state);
        $char = self::peek($state);
        if ($char === '+' || $char === '-') {
            ++$state['offset'];
            $value = self::parseFactor($state);

            return $char === '-' ? ScaledDecimal::fromString('0')->sub($value) : $value;
        }
        if ($char === '(') {
            ++$state['offset'];
            $value = self::parseExpression($state);
            self::skip($state);
            if (self::peek($state) !== ')') {
                throw new \InvalidArgumentException('В формуле стоимости страховки не закрыта скобка.');
            }
            ++$state['offset'];

            return $value;
        }
        if ($char !== '' && ctype_digit($char)) {
            return self::parseNumber($state);
        }
        if ($char !== '' && (ctype_alpha($char) || $char === '_')) {
            return self::parseIdentifier($state);
        }

        throw new \InvalidArgumentException('Некорректная формула стоимости страховки.');
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function parseNumber(array &$state): ScaledDecimal
    {
        $start = $state['offset'];
        $source = $state['source'];
        $length = strlen($source);
        while ($state['offset'] < $length && ctype_digit($source[$state['offset']])) {
            ++$state['offset'];
        }
        if ($state['offset'] < $length && $source[$state['offset']] === '.') {
            ++$state['offset'];
            $fraction = $state['offset'];
            while ($state['offset'] < $length && ctype_digit($source[$state['offset']])) {
                ++$state['offset'];
            }
            if ($state['offset'] === $fraction) {
                throw new \InvalidArgumentException('Некорректное число в формуле стоимости страховки.');
            }
        }

        return ScaledDecimal::fromString(substr($source, $start, $state['offset'] - $start));
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function parseIdentifier(array &$state): ScaledDecimal
    {
        $start = $state['offset'];
        $source = $state['source'];
        $length = strlen($source);
        while ($state['offset'] < $length && (ctype_alnum($source[$state['offset']]) || $source[$state['offset']] === '_')) {
            ++$state['offset'];
        }

        $name = substr($source, $start, $state['offset'] - $start);
        if (!isset($state['variables'][$name])) {
            throw new \InvalidArgumentException(sprintf('Формула стоимости страховки использует неизвестную величину "%s".', $name));
        }

        return $state['variables'][$name];
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function skip(array &$state): void
    {
        $source = $state['source'];
        $length = strlen($source);
        while ($state['offset'] < $length && ctype_space($source[$state['offset']])) {
            ++$state['offset'];
        }
    }

    /**
     * @param array{source: string, offset: int, variables: array<string, ScaledDecimal>} $state
     */
    private static function peek(array &$state): string
    {
        return $state['offset'] < strlen($state['source']) ? $state['source'][$state['offset']] : '';
    }
}
