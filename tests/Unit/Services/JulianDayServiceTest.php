<?php

namespace Pharaonic\Hijri\Tests\Unit\Services;

use Pharaonic\Hijri\Services\Business\JulianDayService;
use PHPUnit\Framework\TestCase;

final class JulianDayServiceTest extends TestCase
{
    public function testGregorianDateCanBeConvertedWithoutCalendarExtension(): void
    {
        self::assertSame(2449019, JulianDayService::fromGregorian(1993, 1, 31));
    }
}
