<?php

declare(strict_types=1);

use Carbon\AbstractTranslator;
use Carbon\Carbon;
use Pharaonic\Hijri\Hijri;
use Pharaonic\Hijri\HijriCarbon;

Carbon::mixin(HijriCarbon::class);

// The adjustment and the locale are process-wide, so every test starts and
// ends with the defaults.
uses()
    ->beforeEach(function (): void {
        Hijri::getInstance()->setHijriAdjustment(-1);
    })
    ->afterEach(function (): void {
        Hijri::getInstance()->setHijriAdjustment(-1);
        Carbon::setLocale('en');
    })
    ->in('Feature', 'Unit');

/**
 * Format the Gregorian date used by the bug reports, optionally in a locale.
 */
function formatGregorian(?string $locale = null): string
{
    $date = Carbon::parse('2024-03-11');

    if ($locale !== null) {
        $date->locale($locale);
    }

    return $date->isoFormat('D MMMM YYYY');
}

/**
 * Get Carbon's shared translator for a locale, as plain Carbon dates use it.
 */
function sharedTranslator(string $locale): AbstractTranslator
{
    $translator = Carbon::now()->locale($locale)->getLocalTranslator();

    expect($translator)->toBeInstanceOf(AbstractTranslator::class);

    assert($translator instanceof AbstractTranslator);

    return $translator;
}
