<?php

declare(strict_types=1);

use Pharaonic\Hijri\Converter\GregorianToHijriConverter;

test('it preserves the legacy conversion result', function (): void {
    $result = (new GregorianToHijriConverter())->convert(new DateTimeImmutable('1993-02-01 19:00:00'), -1);

    expect($result)->toBe(['year' => 1413, 'month' => 8, 'day' => 8]);
});

test('the adjustment is explicit in the converter', function (): void {
    $converter = new GregorianToHijriConverter();
    $date = new DateTimeImmutable('1993-02-01');

    expect($converter->convert($date, -1))->not->toBe($converter->convert($date, 0));
});
