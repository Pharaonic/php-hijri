<?php

declare(strict_types=1);

use Pharaonic\Hijri\Services\Business\JulianDayService;

test('a Gregorian date converts without the calendar extension', function (): void {
    expect(JulianDayService::fromGregorian(1993, 1, 31))->toBe(2449019)
        ->and(JulianDayService::toGregorian(2449019))->toBe(['year' => 1993, 'month' => 1, 'day' => 31]);
});
