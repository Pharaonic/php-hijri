<?php

namespace Pharaonic\Hijri\Tests\Unit\Services;

use Pharaonic\Hijri\Services\Business\AdjustmentService;
use PHPUnit\Framework\TestCase;

final class AdjustmentServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        AdjustmentService::set(-1);

        parent::tearDown();
    }

    public function testAdjustmentStateIsShared(): void
    {
        AdjustmentService::set(2);

        self::assertSame(2, AdjustmentService::get());
    }
}
