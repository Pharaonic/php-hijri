<?php

declare(strict_types=1);

use Carbon\Carbon;
use Pharaonic\Hijri\Exception\InvalidHijriDateException;
use Pharaonic\Hijri\Hijri;

test('a toString() closure format is used', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', 'UTC')->settings([
        'toStringFormat' => fn (Hijri $date): string => $date->format('j F Y'),
    ])->locale('en');

    expect((string) $date)->toBe('1 Ramadan 1445');
});

test('a toString() closure may return a scalar or a Stringable', function (): void {
    $number = Hijri::fromGregorian('2024-03-11', 'UTC')->settings([
        'toStringFormat' => fn (Hijri $date): int => $date->year,
    ]);
    $stringable = Hijri::fromGregorian('2024-03-11', 'UTC')->settings([
        'toStringFormat' => fn (Hijri $date): Stringable => new class () implements Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        },
    ]);

    expect((string) $number)->toBe('1445')
        ->and((string) $stringable)->toBe('stringable');
});

test('a toString() closure returning another value is a type error', function (): void {
    $date = Hijri::fromGregorian('2024-03-11', 'UTC')->settings([
        'toStringFormat' => fn (Hijri $date): array => [],
    ]);

    (string) $date;
})->throws(TypeError::class);

test('locale() without an argument returns the locale', function (): void {
    expect(Hijri::fromGregorian('2024-03-11')->locale('ar')->locale())->toBe('ar');
});

test('parseHijri() reads optional seconds', function (): void {
    expect(Carbon::parseHijri('1445-09-01 20:15')->format('Y-m-d H:i:s'))->toBe('2024-03-11 20:15:00')
        ->and(Carbon::parseHijri('1445-09-01T20:15:07')->format('Y-m-d H:i:s'))->toBe('2024-03-11 20:15:07')
        ->and(Carbon::parseHijri(' 1445-09-01 ')->format('Y-m-d H:i:s'))->toBe('2024-03-11 00:00:00');
});

test('parseHijri() rejects other formats', function (string $date): void {
    expect(fn () => Carbon::parseHijri($date))->toThrow(InvalidHijriDateException::class);
})->with(['1445/09/01', '1445-09-01 20', '1445-09-01 20:15:07.5', '1445-13-01', '']);

test('set() reads numeric strings as Hijri parts', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    expect($date->copy()->set('month', '10')->format('Y-m-d'))->toBe('1445-10-01')
        ->and($date->copy()->set(['year' => '1446', 'day' => 5])->format('Y-m-d'))->toBe('1446-09-05');
});

test('Gregorian units are passed to Carbon', function (): void {
    $date = Hijri::fromGregorian('2024-03-11 10:00', 'UTC');

    expect($date->copy()->addUnit('day', 2)->format('Y-m-d H:i'))->toBe('1445-09-03 10:00')
        ->and($date->copy()->add(90, 'minutes')->format('H:i'))->toBe('11:30')
        ->and($date->copy()->sub('2 days')->format('Y-m-d'))->toBe('1445-08-28');
});

test('like Carbon, an amount of months that is not a number is ignored', function (): void {
    $date = Hijri::fromGregorian('2024-03-11');

    expect($date->copy()->addUnit('month', 'abc')->format('Y-m-d'))->toBe('1445-09-01')
        ->and($date->copy()->addUnit('month', '2')->format('Y-m-d'))->toBe('1445-11-01');
});
