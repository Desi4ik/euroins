<?php

declare(strict_types=1);

namespace App\Infrastructure\Cbr;

use App\Domain\Money\ScaledDecimal;

/**
 * Читает https://www.cbr.ru/scripts/XML_daily.asp. Лента в windows-1251,
 * в Value запятая. Nominal не всегда 1, поэтому курс единицы — Value / Nominal.
 */
final class CbrDailyRatesParser
{
    public function ratePerUnit(string $payload, string $charCode): string
    {
        $xml = $this->load($this->toUtf8($payload));
        foreach ($xml->Valute as $valute) {
            if (strtoupper(trim((string) $valute->CharCode)) !== $charCode) {
                continue;
            }

            $nominal = (int) $valute->Nominal;
            $value = str_replace(',', '.', trim((string) $valute->Value));
            if ($nominal <= 0) {
                throw new \RuntimeException('В ответе ЦБ некорректный Nominal.');
            }

            return ScaledDecimal::fromString($value)->divInt($nominal)->toDecimalString();
        }

        throw new \RuntimeException(sprintf('В ответе ЦБ нет валюты %s.', $charCode));
    }

    private function toUtf8(string $payload): string
    {
        if (!preg_match('/encoding=["\']([^"\']+)["\']/', $payload, $matches)) {
            return $payload;
        }

        $encoding = str_replace('-', '', strtolower($matches[1]));
        if ($encoding === 'utf8') {
            return $payload;
        }

        $converted = mb_convert_encoding($payload, 'UTF-8', $matches[1]);

        return preg_replace('/encoding=["\'][^"\']+["\']/', 'encoding="UTF-8"', $converted, 1) ?? $converted;
    }

    private function load(string $payload): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($payload);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (!$xml instanceof \SimpleXMLElement) {
            throw new \RuntimeException('Некорректный XML курса ЦБ.');
        }

        return $xml;
    }
}
