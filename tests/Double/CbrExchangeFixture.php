<?php

declare(strict_types=1);

namespace App\Tests\Double;

use Symfony\Component\HttpClient\Response\MockResponse;

final class CbrExchangeFixture
{
    public static int $calls = 0;

    public static int $status = 200;

    public static ?string $body = null;

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        ++self::$calls;

        return new MockResponse(self::$body ?? self::defaultXml(), ['http_code' => self::$status]);
    }

    public static function defaultXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<ValCurs Date="02.12.2026" name="Foreign Currency Market">
    <Valute ID="R01239">
        <NumCode>978</NumCode>
        <CharCode>EUR</CharCode>
        <Nominal>1</Nominal>
        <Name>Евро</Name>
        <Value>80,0000</Value>
        <VunitRate>80,0000</VunitRate>
    </Valute>
    <Valute ID="R01235">
        <NumCode>840</NumCode>
        <CharCode>USD</CharCode>
        <Nominal>1</Nominal>
        <Name>Доллар США</Name>
        <Value>90,0000</Value>
        <VunitRate>90,0000</VunitRate>
    </Valute>
</ValCurs>
XML;
    }
}
