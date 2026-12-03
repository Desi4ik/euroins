<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Exception\InvalidInput;
use App\Domain\InsuranceCost\TripPeriod;
use PHPUnit\Framework\TestCase;

final class TripPeriodTest extends TestCase
{
    public function testCountsBothEndpoints(): void
    {
        self::assertSame(3, TripPeriod::between('2025-10-01', '2025-10-03')->days());
        self::assertSame(1, TripPeriod::between('2025-10-01', '2025-10-01')->days());
    }

    public function testRejectsAStartAfterTheEnd(): void
    {
        $this->expectException(InvalidInput::class);
        TripPeriod::between('2025-10-03', '2025-10-01');
    }

    public function testRejectsAnImpossibleCalendarDate(): void
    {
        $this->expectException(InvalidInput::class);
        TripPeriod::between('2025-02-31', '2025-03-01');
    }
}
