<?php

declare(strict_types=1);

// Carbon 2 declares Symfony\Component\Translation\TranslatorInterface as a
// class_alias() when it loads; PHPStan only sees aliases made in a bootstrap.
class_exists(Carbon\Carbon::class);
