<?php

declare(strict_types=1);

use Pharaonic\Hijri\Calendar\HijriCalendar;
use Pharaonic\Hijri\Converter\GregorianToHijriConverter;
use Pharaonic\Hijri\Converter\HijriToGregorianConverter;

test('leap years match the Gregorian to Hijri converter', function (): void {
    $converter = new GregorianToHijriConverter();
    $mismatches = [];

    for ($year = 1; $year <= 3000; $year++) {
        if (($converter->daysInYear($year) === 355) !== HijriCalendar::isLeapYear($year)) {
            $mismatches[] = $year;
        }
    }

    expect($mismatches)->toBe([]);
});

test('every day converts back to the same Gregorian date', function (): void {
    $toHijri = new GregorianToHijriConverter();
    $toGregorian = new HijriToGregorianConverter();
    $day = new DateTimeImmutable('1900-01-01');
    $end = new DateTimeImmutable('2100-12-31');
    $oneDay = new DateInterval('P1D');
    $mismatches = [];

    while ($day <= $end) {
        foreach ([0, -1] as $adjustment) {
            $hijri = $toHijri->convert($day, $adjustment);
            $gregorian = $toGregorian->convert($hijri['year'], $hijri['month'], $hijri['day'], $adjustment);
            $result = sprintf('%04d-%02d-%02d', $gregorian['year'], $gregorian['month'], $gregorian['day']);

            if ($result !== $day->format('Y-m-d')) {
                $mismatches[sprintf('%s, adjustment %d', $day->format('Y-m-d'), $adjustment)] = $result;
            }
        }

        $day = $day->add($oneDay);
    }

    expect($mismatches)->toBe([]);
});

test('the 30th of Dhu Al-Hijjah follows the leap years', function (): void {
    $converter = new HijriToGregorianConverter();

    expect(HijriCalendar::isValidDate(1425, 12, 30))->toBeTrue()
        ->and(HijriCalendar::isValidDate(1426, 12, 30))->toBeFalse()
        ->and($converter->convert(1425, 12, 30, 0))->toBe(['year' => 2005, 'month' => 2, 'day' => 9])
        ->and($converter->convert(1426, 1, 1, 0))->toBe(['year' => 2005, 'month' => 2, 'day' => 10]);
});
