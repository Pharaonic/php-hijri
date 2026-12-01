<?php

declare(strict_types=1);

namespace Pharaonic\Hijri\Services\Business;

final class AdjustmentService
{
    /** @var int */
    private static $days = -1;

    public static function set(int $days): void
    {
        self::$days = $days;
    }

    public static function get(): int
    {
        return self::$days;
    }
}
