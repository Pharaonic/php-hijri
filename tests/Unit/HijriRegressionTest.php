<?php

declare(strict_types=1);

use Carbon\Carbon;
use Pharaonic\Hijri\Converter\GregorianToHijriConverter;
use Pharaonic\Hijri\Hijri;

test('Hijri conversions do not change Gregorian month names', function (): void {
    $before = formatGregorian('en');

    Carbon::parse('2024-03-11')->toHijri()->locale('ar');
    Carbon::parse('2024-03-11')->toHijri()->locale('en');

    expect($before)->toBe('11 March 2024')
        ->and(formatGregorian('en'))->toBe('11 March 2024')
        ->and(formatGregorian('ar'))->toBe('11 مارس 2024')
        ->and(formatGregorian())->toBe('11 March 2024')
        ->and(Carbon::parse('2024-03-11')->translatedFormat('F'))->toBe('March')
        ->and(Carbon::parse('2024-03-11')->monthName)->toBe('March');
});

test('Hijri conversions do not change Gregorian month names of the global locale', function (): void {
    Carbon::setLocale('ar');

    expect(Carbon::parse('2024-03-11')->toHijri()->isoFormat('D MMMM YYYY'))->toBe('1 رَمضان 1445');

    Carbon::parse('2024-03-11')->toHijri()->locale('en');

    expect(formatGregorian())->toBe('11 مارس 2024')
        ->and(formatGregorian('ar'))->toBe('11 مارس 2024')
        ->and(formatGregorian('en'))->toBe('11 March 2024');
});

test('Hijri instances share a dedicated translator per locale', function (): void {
    $first = Hijri::fromGregorian('2024-03-11')->locale('ar');
    $second = Hijri::fromGregorian('2020-10-16')->locale('ar');

    expect(spl_object_id($second->getLocalTranslator()))->toBe(spl_object_id($first->getLocalTranslator()))
        ->and(spl_object_id($first->getLocalTranslator()))->not->toBe(spl_object_id(sharedTranslator('ar')));
});

test('locale variants keep Hijri month names and leave Gregorian dates alone', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, -1);

    expect($date->copy()->locale('ar_EG')->isoFormat('D MMMM YYYY'))->toBe('1 رَمضان 1445')
        ->and($date->copy()->locale('ar-SA')->isoFormat('D MMMM YYYY'))->toBe('1 رَمضان 1445')
        ->and($date->copy()->locale('en_US')->isoFormat('D MMMM YYYY'))->toBe('1 Ramadan 1445')
        ->and(formatGregorian('ar_EG'))->toBe('11 مارس 2024')
        ->and(formatGregorian('ar-SA'))->toBe('11 مارس 2024')
        ->and(formatGregorian('en_US'))->toBe('11 March 2024');
});

test('fallback locales are still used', function (): void {
    // Month names follow the requested locale, weekday names come from the fallback.
    $date = Hijri::fromGregorian('2024-03-11', null, -1)->locale('xx_unknown', 'ar');

    expect($date->isoFormat('dddd D MMMM YYYY'))->toBe('الاثنين 1 Ramadan 1445');
});

test('customized Carbon translations still apply to Hijri dates', function (): void {
    $shared = sharedTranslator('de_CH');
    $shared->setTranslations(['weekdays' => ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.']]);

    try {
        $hijri = Hijri::fromGregorian('2024-03-11', null, -1)->locale('de_CH');
        $gregorian = Carbon::parse('2024-03-11')->locale('de_CH');

        expect($hijri->isoFormat('dddd D MMMM YYYY'))->toBe('Mo. 1 Ramadan 1445')
            ->and($gregorian->isoFormat('dddd D MMMM YYYY'))->toBe('Mo. 11 März 2024')
            ->and(sharedTranslator('de_CH'))->toBe($shared);
    } finally {
        $shared->resetMessages('de_CH');
    }
});

test('the shared instance locale does not leak into conversions', function (): void {
    Hijri::getInstance()->locale('ar');

    expect(Hijri::fromGregorian('2024-03-11', null, -1)->isoFormat('D MMMM YYYY'))->toBe('1 Ramadan 1445')
        ->and(Carbon::parse('2024-03-11')->toHijri()->isoFormat('D MMMM YYYY'))->toBe('1 Ramadan 1445');
});

test('the 29th of Safar is kept', function (string $gregorian, string $hijri, string $english, string $arabic): void {
    $date = Carbon::parse($gregorian)->toHijri(0);

    expect($date->format('Y-m-d'))->toBe($hijri)
        ->and($date->month)->toBe(2)
        ->and($date->day)->toBe(29)
        ->and($date->year)->toBe((int) substr($hijri, 0, 4))
        ->and($date->locale('en')->isoFormat('D MMMM YYYY'))->toBe($english)
        ->and($date->locale('ar')->isoFormat('D MMMM YYYY'))->toBe($arabic);
})->with([
    'Safar 1442' => ['2020-10-16', '1442-02-29', '29 Safar 1442', '29 صفَر 1442'],
    'Safar 1443' => ['2021-10-06', '1443-02-29', '29 Safar 1443', '29 صفَر 1443'],
    'Safar 1445' => ['2023-09-14', '1445-02-29', '29 Safar 1445', '29 صفَر 1445'],
]);

test('the 29th of Safar in every format', function (): void {
    $date = Hijri::fromGregorian('2020-10-16 13:05:09', 'UTC', 0)->locale('en');

    expect($date->monthName)->toBe('Safar')
        ->and($date->format('d/m/Y j n y F M t'))->toBe('29/02/1442 29 2 42 Safar Safar 29')
        ->and($date->format('l, j F Y H:i:s'))->toBe('Friday, 29 Safar 1442 13:05:09')
        ->and($date->format('\Y-\m-\d Y-m-d'))->toBe('Y-m-d 1442-02-29')
        ->and($date->format('c'))->toBe('1442-02-29T13:05:09+00:00')
        ->and($date->format('r'))->toBe('Fri, 29 Safar 1442 13:05:09 +0000')
        ->and($date->format('jS z L w N'))->toBe('29th 58 1 5 5')
        ->and($date->isoFormat('Do DD MM YYYY YY'))->toBe('29th 29 02 1442 42')
        ->and($date->isoFormat('LL'))->toBe('Safar 29, 1442')
        ->and($date->isoFormat('LLLL'))->toBe('Friday, Safar 29, 1442 1:05 PM');
});

test('every day matches the converter', function (): void {
    $converter = new GregorianToHijriConverter();
    $day = new DateTimeImmutable('2000-01-01');
    $end = new DateTimeImmutable('2040-12-31');
    $oneDay = new DateInterval('P1D');
    $previous = null;
    $mismatches = [];

    while ($day <= $end) {
        $expected = $converter->convert($day, 0);
        $hijri = Hijri::fromGregorian($day, null, 0);
        $label = $day->format('Y-m-d');

        // The last day of each month and year must match format('t'), 'z' and 'L'.
        if ($previous !== null && $expected['day'] === 1 && $previous->format('j') !== $previous->format('t')) {
            $mismatches[$label . ' t'] = $previous->format('j t');
        }

        if ($previous !== null && $expected['day'] === 1 && $expected['month'] === 1
            && $previous->format('z') !== ($previous->format('L') === '1' ? '354' : '353')) {
            $mismatches[$label . ' z'] = $previous->format('z L');
        }

        $values = sprintf('%04d-%02d-%02d', $expected['year'], $expected['month'], $expected['day']);

        if ([$expected['year'], $expected['month'], $expected['day']] !== [$hijri->year, $hijri->month, $hijri->day]
            || $hijri->format('Y-m-d') !== $values) {
            $mismatches[$label] = $hijri->format('Y-m-d');
        }

        $previous = $hijri;
        $day = $day->add($oneDay);
    }

    expect($mismatches)->toBe([]);
});

test('changed instances keep reading the Hijri date', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, -1)->addDay();

    expect($date->day)->toBe(2)
        ->and($date->format('Y-m-d'))->toBe('1445-09-02')
        ->and($date->dayOfWeek)->toBe(2)
        ->and($date->isTuesday())->toBeTrue();
});

test('weekday properties follow the original date', function (): void {
    $tuesday = Carbon::parse('2025-10-07')->toHijri(0);

    expect($tuesday->dayOfWeek)->toBe(2)
        ->and($tuesday->dayOfWeekIso)->toBe(2)
        ->and($tuesday->isTuesday())->toBeTrue()
        ->and($tuesday->isWeekday())->toBeTrue()
        ->and($tuesday->isWeekend())->toBeFalse()
        ->and($tuesday->isoFormat('dddd'))->toBe('Tuesday');

    $friday = Carbon::parse('2025-10-10')->toHijri(0);

    expect($friday->dayOfWeek)->toBe(5)
        ->and($friday->dayOfWeekIso)->toBe(5)
        ->and($friday->isFriday())->toBeTrue()
        ->and($friday->isTuesday())->toBeFalse();

    $sunday = Carbon::parse('2025-10-12')->toHijri(0);

    expect($sunday->dayOfWeek)->toBe(0)
        ->and($sunday->dayOfWeekIso)->toBe(7)
        ->and($sunday->isSunday())->toBeTrue()
        ->and($sunday->isWeekend())->toBeTrue();
});

test('toGregorian() returns the original date', function (): void {
    $original = Carbon::parse('2024-03-11 20:15:30.123456', 'Asia/Riyadh');
    $gregorian = $original->toHijri()->toGregorian();

    expect(get_class($gregorian))->toBe(Carbon::class)
        ->and($gregorian->format('Y-m-d H:i:s.u e'))->toBe('2024-03-11 20:15:30.123456 Asia/Riyadh')
        ->and($gregorian->eq($original))->toBeTrue();
});

test('toGregorian() uses the adjustment of the conversion', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, 1);

    expect($date->format('Y-m-d'))->toBe('1445-09-03')
        ->and($date->toGregorian()->format('Y-m-d'))->toBe('2024-03-11')
        ->and(Carbon::parse('2024-03-11')->toHijri(-2)->toGregorian()->format('Y-m-d'))->toBe('2024-03-11');
});

test('toGregorian() keeps the microseconds before the epoch', function (): void {
    $date = Carbon::parse('1960-05-01 12:00:00.250000', 'UTC')->toHijri();

    expect($date->toGregorian()->format('Y-m-d H:i:s.u'))->toBe('1960-05-01 12:00:00.250000');
});

test('toGregorian() of the 29th of Safar', function (): void {
    $date = Hijri::fromGregorian('2023-09-15');

    expect($date->format('Y-m-d'))->toBe('1445-02-29')
        ->and($date->toGregorian()->format('Y-m-d'))->toBe('2023-09-15');
});

test('toGregorian() returns a new instance each time', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    $date->toGregorian()->addYear();

    expect($date->toGregorian()->format('Y-m-d'))->toBe('2024-03-11')
        ->and($date->format('Y-m-d'))->toBe('1445-09-01');
});

test('toGregorian() of a changed instance', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 08:00', 'Africa/Cairo', 1)->addDay()->setTime(21, 45);

    expect($date->format('Y-m-d'))->toBe('1445-09-04')
        ->and($date->toGregorian()->format('Y-m-d H:i:s e'))->toBe('2024-03-12 21:45:00 Africa/Cairo');
});

test('toGregorian() of an instance made by Carbon', function (): void {
    $date = Hijri::create(2024, 3, 11, 10, 30, 0, 'UTC');

    expect($date->toGregorian()->format('Y-m-d H:i:s e'))->toBe('2024-03-11 10:30:00 UTC');
});

test('toGregorian() round trips every day', function (): void {
    $oneDay = new DateInterval('P1D');
    $mismatches = [];

    foreach ([-2, -1, 0, 1, 2] as $adjustment) {
        $day = new DateTimeImmutable('2019-01-01 13:00:00');
        $end = new DateTimeImmutable('2026-12-31');

        while ($day <= $end) {
            $result = Hijri::fromGregorian($day, null, $adjustment)->toGregorian()->format('Y-m-d H:i:s');

            if ($result !== $day->format('Y-m-d H:i:s')) {
                $mismatches[sprintf('%s with adjustment %d', $day->format('Y-m-d'), $adjustment)] = $result;
            }

            $day = $day->add($oneDay);
        }
    }

    expect($mismatches)->toBe([]);
});
