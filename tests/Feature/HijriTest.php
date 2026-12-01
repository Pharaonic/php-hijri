<?php

declare(strict_types=1);

use Carbon\Carbon;
use Pharaonic\Hijri\Calendar\HijriCalendar;
use Pharaonic\Hijri\Exception\InvalidHijriDateException;
use Pharaonic\Hijri\Hijri;

beforeEach(function (): void {
    $this->date = Carbon::parse('01-02-1993 19:00:00');
});

test('the legacy Carbon mixin API remains compatible', function (): void {
    expect($this->date->toHijri()->isoFormat('LLLL'))->toBe('Monday, Sha\'aban 8, 1413 7:00 PM');
});

test('the Arabic locale remains compatible', function (): void {
    expect($this->date->toHijri()->locale('ar')->isoFormat('LLLL'))->toBe('الاثنين 8 شَعبان 1413 19:00');
});

test('English Hijri month names', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, -1);

    expect($date->locale('en')->isoFormat('D MMMM YYYY'))->toBe('1 Ramadan 1445');
});

test('Arabic Hijri month names', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', null, -1);

    expect($date->locale('ar')->isoFormat('D MMMM YYYY'))->toBe('1 رَمضان 1445');
});

test('a direct parse is safe without calling getInstance() first', function (): void {
    expect(Hijri::parse('01-02-1993 19:00:00')->format('Y-m-d'))->toBe('1413-08-08');
});

test('a per-call adjustment does not change the global adjustment', function (): void {
    expect(Hijri::getInstance()->getHijriAdjustment())->toBe(-1);

    $date = $this->date->copy()->toHijri(0);

    expect(Hijri::getInstance()->getHijriAdjustment())->toBe(-1)
        ->and($date->format('Y-m-d'))->not->toBe('1413-08-08');
});

test('a Gregorian Carbon date can be created from Hijri components', function (): void {
    expect(Carbon::fromHijri(1413, 8, 8)->format('Y-m-d'))->toBe('1993-02-01');
});

test('a Hijri date with a time can be parsed', function (): void {
    expect(Carbon::parseHijri('1413-08-08 19:30:45')->format('Y-m-d H:i:s'))->toBe('1993-02-01 19:30:45');
});

test('the Hijri calendar validates dates', function (): void {
    expect(HijriCalendar::isValidDate(1445, 9, 1))->toBeTrue()
        ->and(HijriCalendar::isValidDate(1445, 13, 1))->toBeFalse()
        ->and(HijriCalendar::daysInMonth(1445, 9))->toBe(30);
});

test('an invalid Hijri date throws an exception', function (): void {
    Carbon::fromHijri(1445, 13, 1);
})->throws(InvalidHijriDateException::class);
