<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Http\CalculationRequestGate;
use PHPUnit\Framework\TestCase;

final class CalculationRequestGateTest extends TestCase
{
    public function testRejectsBrokenJsonWithoutAKernel(): void
    {
        $rejection = CalculationRequestGate::reject('POST', CalculationRequestGate::PATH, 'application/json', '{');

        self::assertNotNull($rejection);
        self::assertSame(400, $rejection['status']);
        self::assertSame('invalid_json', json_decode($rejection['body'], true)['error']);
    }

    public function testRejectsUnknownSumFromTheSameConfig(): void
    {
        $rejection = CalculationRequestGate::reject(
            'POST',
            CalculationRequestGate::PATH,
            'application/json',
            '{"insuredSum":10000,"startDate":"2025-10-01","endDate":"2025-10-03","currency":"EUR"}',
        );

        self::assertNotNull($rejection);
        self::assertSame(422, $rejection['status']);
        self::assertSame('unsupported_insured_sum', json_decode($rejection['body'], true)['error']);
    }

    public function testRejectsANumericString(): void
    {
        $rejection = CalculationRequestGate::reject(
            'POST',
            CalculationRequestGate::PATH,
            'application/json',
            '{"insuredSum":"30000","startDate":"2025-10-01","endDate":"2025-10-03","currency":"EUR"}',
        );

        self::assertNotNull($rejection);
        self::assertSame(422, $rejection['status']);
    }

    public function testLetsAWellFormedQuoteThrough(): void
    {
        $rejection = CalculationRequestGate::reject(
            'POST',
            CalculationRequestGate::PATH,
            'application/json; charset=utf-8',
            '{"insuredSum":30000,"startDate":"2025-10-01","endDate":"2025-10-03","currency":"EUR"}',
        );

        self::assertNull($rejection);
    }

    public function testIgnoresOtherRoutes(): void
    {
        self::assertNull(CalculationRequestGate::reject('POST', '/api/v1/access-keys', 'application/json', '{'));
    }
}
