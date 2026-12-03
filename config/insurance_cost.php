<?php

declare(strict_types=1);

/**
 * Стоимость страховки без правки PHP.
 *
 * currency_formula считает сумму в валюте договора.
 * rub_formula считает сумму в рублях. Переменная cost — уже округлённая
 * сумма в валюте договора (2 знака), exchangeRate — курс ЦБ (4 знака).
 *
 * Доступные величины: dailyCoefficient, days, insuredSum, exchangeRate,
 * а в рублёвой формуле ещё cost. Свои имена добавляются в parameters
 * и сразу могут войти в текст формулы.
 *
 * Пример другой формулы без изменения кода:
 *   'currency_formula' => 'dailyCoefficient * days * season',
 *   'parameters' => ['season' => '1.15'],
 */
return [
    'currencies' => ['EUR', 'USD'],
    'daily_coefficients' => [
        30000 => '0.6',
        50000 => '0.8',
    ],
    'currency_formula' => 'dailyCoefficient * days',
    'rub_formula' => 'cost * exchangeRate',
    'parameters' => [],
];
