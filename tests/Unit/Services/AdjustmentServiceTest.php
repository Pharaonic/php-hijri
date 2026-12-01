<?php

declare(strict_types=1);

use Pharaonic\Hijri\Hijri;
use Pharaonic\Hijri\Services\Business\AdjustmentService;

test('the adjustment state is shared', function (): void {
    AdjustmentService::set(2);

    expect(AdjustmentService::get())->toBe(2)
        ->and(Hijri::getInstance()->getHijriAdjustment())->toBe(2);
});
