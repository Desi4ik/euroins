<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Cbr\CbrDailyRatesParser;
use PHPUnit\Framework\TestCase;

final class CbrDailyRatesParserTest extends TestCase
{
    public function testReadsCommaDecimals(): void
    {
        $parser = new CbrDailyRatesParser();

        self::assertSame('80', $parser->ratePerUnit(self::xml('80,0000', 1), 'EUR'));
    }

    public function testDividesByNominal(): void
    {
        $parser = new CbrDailyRatesParser();

        self::assertSame('80', $parser->ratePerUnit(self::xml('800,0000', 10), 'EUR'));
    }

    public function testDecodesWindows1251(): void
    {
        $parser = new CbrDailyRatesParser();
        $utf8 = self::xml('90,5000', 1);
        $payload = mb_convert_encoding($utf8, 'Windows-1251', 'UTF-8');
        $payload = str_replace('encoding="UTF-8"', 'encoding="windows-1251"', $payload);

        self::assertSame('90.5', $parser->ratePerUnit($payload, 'EUR'));
    }

    private static function xml(string $value, int $nominal): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ValCurs Date="02.12.2026" name="Foreign Currency Market">
    <Valute ID="R01239">
        <CharCode>EUR</CharCode>
        <Nominal>{$nominal}</Nominal>
        <Name>Евро</Name>
        <Value>{$value}</Value>
    </Valute>
</ValCurs>
XML;
    }
}
