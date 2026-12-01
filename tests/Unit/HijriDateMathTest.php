<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Pharaonic\Hijri\Calendar\HijriCalendar;
use Pharaonic\Hijri\Converter\HijriToGregorianConverter;
use Pharaonic\Hijri\Hijri;

test('the instance holds the Gregorian date', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 08:30:00', 'UTC');
    $timestamp = Carbon::parse('2024-03-11 08:30:00', 'UTC')->getTimestamp();

    expect($date->format('Y-m-d'))->toBe('1445-09-01')
        ->and($date->rawFormat('Y-m-d H:i:s'))->toBe('2024-03-11 08:30:00')
        ->and($date->getTimestamp())->toBe($timestamp)
        ->and($date->timestamp)->toBe($timestamp)
        ->and($date->format('U'))->toBe((string) $date->getTimestamp());
});

test('comparisons with Gregorian dates', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 12:00', 'UTC');

    expect($date->diffInDays(Carbon::parse('2024-03-11 12:00', 'UTC')))->toEqual(0)
        ->and($date->diffInDays(Carbon::parse('2024-03-21 12:00', 'UTC'), true))->toEqual(10)
        ->and($date->diffInHours(Carbon::parse('2024-03-13 00:00', 'UTC'), true))->toEqual(36)
        ->and($date->eq(Carbon::parse('2024-03-11 12:00', 'UTC')))->toBeTrue()
        ->and($date->lt(Carbon::parse('2024-03-12', 'UTC')))->toBeTrue()
        ->and($date->gt(Carbon::parse('2024-03-10', 'UTC')))->toBeTrue()
        ->and($date->between(Carbon::parse('2024-03-10', 'UTC'), Carbon::parse('2024-03-12', 'UTC')))->toBeTrue()
        ->and($date->isPast())->toBeTrue()
        ->and($date->isFuture())->toBeFalse()
        ->and(Carbon::parse('2024-03-11 12:00', 'UTC')->eq($date))->toBeTrue()
        ->and($date->isSameDay(Carbon::parse('2024-03-11', 'UTC')))->toBeTrue();
});

test('day math follows the real date', function (): void {
    $date = Hijri::fromGregorian('2023-09-15');

    expect($date->format('Y-m-d'))->toBe('1445-02-29')
        ->and($date->copy()->addDay()->format('Y-m-d'))->toBe('1445-03-01')
        ->and($date->copy()->subDay()->format('Y-m-d'))->toBe('1445-02-28')
        ->and($date->copy()->addWeek()->format('Y-m-d'))->toBe('1445-03-07')
        ->and($date->copy()->addHours(24)->format('Y-m-d'))->toBe('1445-03-01');
});

test('every day adds up to the next day', function (): void {
    $day = new DateTimeImmutable('2019-01-01');
    $end = new DateTimeImmutable('2026-12-31');
    $oneDay = new DateInterval('P1D');
    $mismatches = [];

    while ($day <= $end) {
        $next = $day->add($oneDay);
        $expected = Hijri::fromGregorian($next)->format('Y-m-d');
        $result = Hijri::fromGregorian($day)->addDay()->format('Y-m-d');

        if ($result !== $expected) {
            $mismatches[$day->format('Y-m-d')] = $result;
        }

        $day = $next;
    }

    expect($mismatches)->toBe([]);
});

test('month math from the report', function (): void {
    $date = Hijri::fromGregorian('2023-09-15');

    expect($date->copy()->addMonth()->format('Y-m-d'))->toBe('1445-03-29')
        ->and($date->copy()->subMonth()->format('Y-m-d'))->toBe('1445-01-29')
        ->and($date->copy()->addYear()->format('Y-m-d'))->toBe('1446-02-29');
});

test('adding months in the Hijri calendar', function (): void {
    $converter = new HijriToGregorianConverter();
    $day = new DateTimeImmutable('2022-01-01 13:00:00');
    $end = new DateTimeImmutable('2025-12-31');
    $fiveDays = new DateInterval('P5D');
    $mismatches = [];

    while ($day <= $end) {
        $date = Hijri::fromGregorian($day);

        foreach ([-25, -13, -1, 1, 2, 11, 12, 30] as $months) {
            $total = ($date->year * 12) + $date->month - 1 + $months;
            $year = intdiv($total, 12);
            $month = $total % 12 + 1;
            $daysInMonth = HijriCalendar::daysInMonth($year, $month);
            $expected = $converter->convert($year, $month, min($date->day, $daysInMonth), -1);
            $label = sprintf('%s %+d months', $date->format('Y-m-d'), $months);

            $result = $date->copy()->addMonthsNoOverflow($months);
            $overflow = $date->copy()->addMonthsWithOverflow($months);

            $expectedOverflow = $date->day <= $daysInMonth
                ? $result->rawFormat('Y-m-d')
                : $result->copy()->addDay()->rawFormat('Y-m-d');

            if ($result->rawFormat('Y-m-d H:i:s') !== vsprintf('%04d-%02d-%02d 13:00:00', $expected)
                || [$result->year, $result->month] !== [$year, $month]
                || $overflow->rawFormat('Y-m-d') !== $expectedOverflow
                || ($date->day > $daysInMonth && $overflow->day !== 1)) {
                $mismatches[$label] = [$result->rawFormat('Y-m-d H:i:s'), $overflow->rawFormat('Y-m-d')];
            }
        }

        $day = $day->add($fiveDays);
    }

    expect($mismatches)->toBe([]);
});

test('overflow of the 30th day', function (): void {
    // 1445-01-30: Safar 1445 has 29 days.
    $date = Hijri::fromGregorian('2023-08-17');

    expect($date->format('Y-m-d'))->toBe('1445-01-30')
        ->and($date->copy()->addMonthNoOverflow()->format('Y-m-d'))->toBe('1445-02-29')
        ->and($date->copy()->addMonthWithOverflow()->format('Y-m-d'))->toBe('1445-03-01')
        ->and($date->copy()->addMonthsNoOverflow(1)->format('Y-m-d'))->toBe('1445-02-29');

    // 1445-12-30 (leap year) to 1446-12, which has 29 days.
    $date = Hijri::fromGregorian('2024-07-07');

    expect($date->format('Y-m-d'))->toBe('1445-12-30')
        ->and($date->copy()->addYearNoOverflow()->format('Y-m-d'))->toBe('1446-12-29')
        ->and($date->copy()->addYearWithOverflow()->format('Y-m-d'))->toBe('1447-01-01');
});

test('other units are Hijri too', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    expect($date->copy()->addQuarter()->format('Y-m-d'))->toBe('1445-12-01')
        ->and($date->copy()->addDecade()->format('Y-m-d'))->toBe('1455-09-01')
        ->and($date->copy()->addCentury()->format('Y-m-d'))->toBe('1545-09-01')
        ->and($date->copy()->add(1, 'year')->format('Y-m-d'))->toBe('1446-09-01')
        ->and($date->copy()->add('month', 1)->format('Y-m-d'))->toBe('1445-10-01')
        ->and($date->copy()->sub(1, 'month')->format('Y-m-d'))->toBe('1445-08-01');
});

test('intervals are Hijri', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 10:00');

    expect($date->copy()->add(CarbonInterval::months(2))->format('Y-m-d'))->toBe('1445-11-01')
        ->and($date->copy()->add(new DateInterval('P1M2D'))->format('Y-m-d H:i'))->toBe('1445-10-03 10:00')
        ->and($date->copy()->sub(new DateInterval('P1Y'))->format('Y-m-d'))->toBe('1444-09-01')
        ->and($date->copy()->add('1 year 1 month 2 hours 30 minutes')->format('Y-m-d H:i'))->toBe('1446-10-01 12:30')
        ->and($date->copy()->sub(CarbonInterval::month())->format('Y-m-d'))->toBe('1445-08-01');

    $interval = new DateInterval('P1M');
    $interval->invert = 1;

    expect($date->copy()->add($interval)->format('Y-m-d'))->toBe('1445-08-01');

    $months = [];

    foreach (CarbonPeriod::create($date, '1 month', 3) as $month) {
        $months[] = $month->format('Y-m-d');
    }

    expect($months)->toBe(['1445-09-01', '1445-10-01', '1445-11-01']);
});

test('setting Hijri parts', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 09:15');

    expect($date->copy()->setYear(1446)->format('Y-m-d H:i'))->toBe('1446-09-01 09:15')
        ->and($date->copy()->month(10)->format('Y-m-d'))->toBe('1445-10-01')
        ->and($date->copy()->day(15)->format('Y-m-d'))->toBe('1445-09-15')
        ->and($date->copy()->setDay(15)->format('Y-m-d'))->toBe('1445-09-15')
        ->and($date->copy()->set(['year' => 1440, 'month' => 2])->format('Y-m-d'))->toBe('1440-02-01')
        ->and($date->copy()->setDate(1440, 2, 10)->format('Y-m-d H:i'))->toBe('1440-02-10 09:15')
        ->and($date->copy()->setDateTime(1440, 2, 10, 7, 0)->format('Y-m-d H:i'))->toBe('1440-02-10 07:00')
        ->and($date->copy()->dayOfYear(1)->format('Y-m-d'))->toBe('1445-01-01');

    $changed = $date->copy();
    $changed->year = 1446;
    $changed->month = 1;
    $changed->day = 10;

    expect($changed->format('Y-m-d'))->toBe('1446-01-10')
        ->and($changed->toGregorian()->format('Y-m-d'))->toBe('2024-07-17');
});

test('setting a day out of range moves the date', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    // Safar 1445 has 29 days.
    expect($date->copy()->setDate(1445, 2, 30)->format('Y-m-d'))->toBe('1445-03-01')
        ->and($date->copy()->setDate(1445, 2, 0)->format('Y-m-d'))->toBe('1445-01-30')
        ->and($date->copy()->setDate(1445, 13, 1)->format('Y-m-d'))->toBe('1446-01-01')
        ->and($date->copy()->setDate(1445, 0, 1)->format('Y-m-d'))->toBe('1444-12-01');
});

test('boundaries', function (): void {
    $date = Hijri::fromGregorian('2024-03-21 15:00');

    expect($date->copy()->startOfMonth()->format('Y-m-d H:i:s'))->toBe('1445-09-01 00:00:00')
        ->and($date->copy()->endOfMonth()->format('Y-m-d H:i:s'))->toBe('1445-09-30 23:59:59')
        ->and($date->copy()->startOfQuarter()->format('Y-m-d'))->toBe('1445-07-01')
        ->and($date->copy()->endOfQuarter()->format('Y-m-d'))->toBe('1445-09-30')
        ->and($date->copy()->startOfYear()->format('Y-m-d H:i:s'))->toBe('1445-01-01 00:00:00')
        ->and($date->copy()->endOfYear()->format('Y-m-d H:i:s'))->toBe('1445-12-30 23:59:59')
        ->and($date->copy()->startOfDecade()->format('Y-m-d'))->toBe('1440-01-01')
        ->and($date->copy()->endOfDecade()->format('Y-m-d'))->toBe('1449-12-29')
        ->and($date->copy()->startOfCentury()->format('Y-m-d'))->toBe('1401-01-01')
        ->and($date->copy()->endOfCentury()->format('Y-m-d'))->toBe('1500-12-29')
        ->and($date->copy()->startOfMillennium()->format('Y-m-d'))->toBe('1001-01-01')
        ->and($date->copy()->endOfMillennium()->format('Y-m-d'))->toBe('2000-12-29')
        ->and($date->copy()->startOfYear()->toGregorian()->format('Y-m-d'))->toBe('2023-07-19')
        ->and($date->copy()->startOf('month')->format('Y-m-d'))->toBe('1445-09-01')
        ->and($date->copy()->endOf('month')->format('Y-m-d'))->toBe('1445-09-30');
});

test('first, last and nth weekdays', function (): void {
    $date = Hijri::fromGregorian('2024-03-21');

    expect($date->copy()->firstOfMonth()->format('Y-m-d'))->toBe('1445-09-01')
        ->and($date->copy()->lastOfMonth()->format('Y-m-d'))->toBe('1445-09-30')
        ->and($date->copy()->firstOfMonth(Carbon::FRIDAY)->format('Y-m-d l'))->toBe('1445-09-05 Friday')
        ->and($date->copy()->lastOfMonth(Carbon::FRIDAY)->format('Y-m-d l'))->toBe('1445-09-26 Friday')
        ->and($date->copy()->firstOfMonth(Carbon::MONDAY)->format('Y-m-d l'))->toBe('1445-09-01 Monday')
        ->and($date->copy()->nthOfMonth(2, Carbon::FRIDAY)->format('Y-m-d l'))->toBe('1445-09-12 Friday')
        ->and($date->copy()->nthOfMonth(6, Carbon::MONDAY))->toBeFalse()
        ->and($date->copy()->nthOfQuarter(1, Carbon::SATURDAY)->format('Y-m-d l'))->toBe('1445-07-02 Saturday')
        ->and($date->copy()->nthOfYear(1, Carbon::SUNDAY)->format('Y-m-d l'))->toBe('1445-01-05 Sunday')
        ->and($date->copy()->firstOfYear()->format('Y-m-d'))->toBe('1445-01-01')
        ->and($date->copy()->lastOfYear()->format('Y-m-d'))->toBe('1445-12-30')
        ->and($date->copy()->firstOfQuarter()->format('Y-m-d'))->toBe('1445-07-01')
        ->and($date->copy()->lastOfQuarter()->format('Y-m-d'))->toBe('1445-09-30');
});

test('Hijri values', function (): void {
    $date = Hijri::fromGregorian('2024-03-21');

    expect($date->year)->toBe(1445)
        ->and($date->month)->toBe(9)
        ->and($date->day)->toBe(11)
        ->and($date->daysInMonth)->toBe(30)
        ->and($date->dayOfYear)->toBe(247)
        ->and($date->daysInYear)->toBe(355)
        ->and($date->isLeapYear())->toBeTrue()
        ->and($date->quarter)->toBe(3)
        ->and($date->decade)->toBe(145)
        ->and($date->century)->toBe(15)
        ->and($date->weekOfMonth)->toBe(2)
        ->and($date->englishMonth)->toBe('Ramadan')
        ->and($date->dayOfWeek)->toBe(4)
        ->and($date->isThursday())->toBeTrue()
        ->and($date->copy()->endOfMonth()->isLastOfMonth())->toBeTrue()
        ->and($date->isLastOfMonth())->toBeFalse()
        ->and(Hijri::fromGregorian('2024-07-08')->isLeapYear())->toBeFalse();
});

test('differences in Hijri months and years', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    expect($date->diffInMonths($date->copy()->addYear(), true))->toEqual(12)
        ->and($date->diffInMonths(Carbon::parse('2024-04-10'), true))->toEqual(1)
        ->and((int) $date->diffInMonths(Carbon::parse('2024-04-09'), true))->toBe(0)
        ->and((int) $date->diffInMonths(Carbon::parse('2025-03-01'), true))->toBe(12)
        ->and((int) $date->diffInQuarters(Carbon::parse('2025-03-01'), true))->toBe(4)
        ->and((int) $date->diffInYears(Carbon::parse('2057-03-11'), true))->toBe(34)
        // 2056-03-11 is 1478-08-23.
        ->and((int) $date->diffInYears(Carbon::parse('2056-03-11'), true))->toBe(32)
        ->and((int) $date->diffInYears($date->copy()->addYear(), true))->toBe(1)
        ->and((int) Hijri::fromGregorian('2025-03-01')->diffInYears($date, true))->toBe(1);

    Carbon::setTestNow('2026-10-07');

    try {
        // 1990-01-01 is 1410-06-04; 2026-10-07 is 1448-04-25.
        expect(Hijri::fromGregorian('1990-01-01')->age)->toBe(37);
    } finally {
        Carbon::setTestNow();
    }
});

test('same-unit checks are Hijri', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    expect($date->isSameMonth(Carbon::parse('2024-04-09')))->toBeTrue()
        ->and($date->isSameMonth(Carbon::parse('2024-04-10')))->toBeFalse()
        ->and($date->isSameMonth(Carbon::parse('2024-03-10')))->toBeFalse()
        ->and($date->isSameYear(Carbon::parse('2024-07-06')))->toBeTrue()
        ->and($date->isSameYear(Carbon::parse('2024-07-08')))->toBeFalse()
        ->and($date->isSameQuarter(Carbon::parse('2024-01-13')))->toBeTrue()
        ->and($date->isSameQuarter(Carbon::parse('2024-04-10')))->toBeFalse()
        ->and($date->isSameUnit('month', Carbon::parse('2024-03-20')))->toBeTrue()
        ->and($date->isBirthday(Carbon::parse('2025-03-01')))->toBeTrue()
        ->and($date->isBirthday(Carbon::parse('2025-03-11')))->toBeFalse()
        ->and(Hijri::now()->isCurrentMonth())->toBeTrue()
        ->and(Hijri::now()->isCurrentYear())->toBeTrue()
        ->and(Hijri::now()->addMonth()->isNextMonth())->toBeTrue();
});

test('the adjustment of the instance is kept', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, 1);

    expect($date->format('Y-m-d'))->toBe('1445-09-03')
        ->and($date->copy()->addMonth()->format('Y-m-d'))->toBe('1445-10-03')
        ->and($date->copy()->addMonth()->toGregorian()->format('Y-m-d'))->toBe('2024-04-10')
        ->and($date->copy()->startOfMonth()->toGregorian()->format('Y-m-d'))->toBe('2024-03-09');

    Hijri::getInstance()->setHijriAdjustment(0);

    expect($date->format('Y-m-d'))->toBe('1445-09-03')
        ->and(Hijri::fromGregorian('2024-03-11')->format('Y-m-d'))->toBe('1445-09-02')
        ->and(Hijri::now()->format('Y-m-d'))->toBe(Hijri::fromGregorian('now')->format('Y-m-d'))
        ->and(Hijri::fromGregorian('now', null, 2)->isToday())->toBeTrue()
        ->and(Hijri::fromGregorian('yesterday', null, 2)->isYesterday())->toBeTrue()
        ->and(Hijri::fromGregorian('tomorrow', null, 2)->isTomorrow())->toBeTrue();
});

test('timezones', function (): void {
    $date = Hijri::fromGregorian('2024-03-10 23:00', 'UTC');

    expect($date->format('Y-m-d'))->toBe('1445-08-29')
        ->and($date->copy()->setTimezone('Asia/Riyadh')->format('Y-m-d H:i'))->toBe('1445-09-01 02:00')
        ->and($date->copy()->setTimezone('Asia/Riyadh')->getTimestamp())->toBe($date->getTimestamp());

    $shifted = Hijri::fromGregorian('2024-03-11 10:00', 'UTC')->shiftTimezone('Asia/Riyadh');

    expect($shifted->format('Y-m-d H:i e'))->toBe('1445-09-01 10:00 Asia/Riyadh')
        ->and($shifted->toGregorian()->format('c'))->toBe('2024-03-11T10:00:00+03:00');
});

test('fromGregorian() keeps the exact instant', function (): void {
    if (PHP_VERSION_ID < 80100) {
        $this->markTestSkipped('PHP 8.0 loses the second of two repeated hours in DateTime::setTimezone().');
    }

    // 01:30 happens twice in New York on 2024-11-03; this is the second one.
    $repeated = (new DateTime('@1730615400'))->setTimezone(new DateTimeZone('America/New_York'));
    $date = Hijri::fromGregorian($repeated);

    expect($date->getTimestamp())->toBe(1730615400)
        ->and($date->format('Y-m-d H:i e'))->toBe('1446-05-01 01:30 America/New_York')
        ->and($date->toGregorian()->getTimestamp())->toBe(1730615400)
        ->and(Hijri::fromGregorian($repeated, 'UTC')->rawFormat('Y-m-d H:i'))->toBe('2024-11-03 06:30');
});

test('strings', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 08:30:15', 'UTC')->locale('en');

    expect((string) $date)->toBe('1445-09-01 08:30:15')
        ->and($date->toDateString())->toBe('1445-09-01')
        ->and($date->toDateTimeString())->toBe('1445-09-01 08:30:15')
        ->and($date->toDateTimeString('minute'))->toBe('1445-09-01 08:30')
        ->and($date->toFormattedDateString())->toBe('Ramadan 1, 1445')
        ->and($date->toFormattedDayDateString())->toBe('Mon, Ramadan 1, 1445')
        ->and($date->toDayDateTimeString())->toBe('Mon, Ramadan 1, 1445 8:30 AM')
        ->and($date->format('c'))->toBe('1445-09-01T08:30:15+00:00')
        ->and($date->toISOString())->toBe('2024-03-11T08:30:15.000000Z')
        ->and(json_encode($date))->toBe('"2024-03-11T08:30:15.000000Z"')
        ->and($date->toAtomString())->toBe('2024-03-11T08:30:15+00:00');

    $array = $date->toArray();

    expect([$array['year'], $array['month'], $array['day'], $array['dayOfWeek']])->toBe([1445, 9, 1, 1])
        ->and($array['formatted'])->toBe('1445-09-01 08:30:15');
});

test('instances made by Carbon are Hijri', function (): void {
    expect(Hijri::create(2024, 3, 11)->format('Y-m-d'))->toBe('1445-09-01')
        ->and(Hijri::createFromDate(2024, 3, 11)->format('Y-m-d'))->toBe('1445-09-01')
        ->and(Hijri::createFromFormat('d/m/Y', '11/03/2024')->format('Y-m-d'))->toBe('1445-09-01')
        ->and(Hijri::create(2024, 3, 11)->locale('en')->format('F'))->toBe('Ramadan')
        ->and(Hijri::now()->format('Y-m-d F'))->toBe(Carbon::now()->toHijri()->format('Y-m-d F'));
});

test('copies and serialization', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 08:30:15.250000', 'Asia/Riyadh', 1);
    $copy = unserialize(serialize($date));

    expect($copy)->toBeInstanceOf(Hijri::class)
        ->and($copy->format('Y-m-d H:i:s.u e'))->toBe('1445-09-03 08:30:15.250000 Asia/Riyadh')
        ->and($copy->toGregorian()->format('Y-m-d'))->toBe('2024-03-11');

    $immutable = $date->toImmutable();

    expect($immutable)->toBeInstanceOf(CarbonImmutable::class)
        ->and($immutable->format('Y-m-d H:i:s'))->toBe('2024-03-11 08:30:15')
        ->and(Carbon::instance($date)->format('Y-m-d'))->toBe('1445-09-03')
        ->and($date->toHijri(0)->format('Y-m-d'))->toBe('1445-09-02');
});
