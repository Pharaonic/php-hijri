# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

Hijri (Islamic) dates on top of Carbon: Gregorian to Hijri conversion, Hijri to Gregorian conversion and parsing, Hijri date math, and Arabic/English Hijri month names. Laravel integration belongs to `laravel-hijri`.

## Supported PHP lines

One branch per PHP minor, each requiring exactly that minor (`"php": ">=8.0 <8.1"`):

```text
8.0.x  8.1.x  8.2.x  8.3.x  8.4.x  8.5.x  8.6.x
```

`8.0.x` and `8.1.x` require Carbon `^2.55`; the later lines require `^2.62.1 || ^3.0`.

## Public API invariants

- A `Hijri` instance holds the real (Gregorian) date and time. `getTimestamp()`, comparisons, `rawFormat()`, ISO and JSON output are Gregorian; `year`, `month`, `day`, date math, `format()`, `isoFormat()` and the string helpers are Hijri.
- Each instance keeps the adjustment it was converted with. The global adjustment (default `-1`) is process-wide: a change made in a long-running worker stays for the next job or request.
- `HijriCalendar`, `GregorianToHijriConverter` and `HijriToGregorianConverter` share one leap-year rule: years 2, 5, 7, 10, 13, 15, 18, 21, 24, 26 and 29 of each 30-year cycle.
- Hijri month names live in dedicated translator copies; Carbon's shared translators are never written to.

## Package-specific constraints

- No PHP extension is required: Julian Day math is plain PHP.
- Carbon 2 declares `Symfony\Component\Translation\TranslatorInterface` as a class alias when it loads, so `tests/phpstan-bootstrap.php` loads Carbon before analysis.
- Carbon 3 returns floats from `diffInMonths()`/`diffInYears()`; lines that allow Carbon 3 load the matching `HijriDifference` trait.

## Branch notes

Each line uses the dev tools that run on its own PHP. `8.2.x` uses Pest 3, PHPStan 2 and Pint with the `per` preset.

Static analysis is judged with the highest dependencies (Carbon 3), as in CI: with Carbon 2 installed, PHPStan reports the Carbon 3 types and enums the code also supports. On Carbon 3, Pest prints `Carbon::fromHijri()` and `Carbon::parseHijri()` tests as warnings: Carbon's mixin suppresses a "Cannot bind an instance to a static closure" warning that Pest's printer still shows. The run passes.

## Documentation

https://pharaonic.dev/packages/php/hijri

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
