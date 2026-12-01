## Upgrade Guide

Every release of this line requires PHP 8.3. Most upgrades need no code change; the steps below cover the releases that do. The full list of changes is in the [changelog]({package.githubUrl}/blob/8.3.x/CHANGELOG.md).

### Upgrading to 8.3.7

The adjustment and Julian Day classes moved out of `Support` into `Services\Business`, with the same static methods. The old names no longer exist. Code that only uses `setHijriAdjustment()`, `getHijriAdjustment()` or per-call adjustments needs no change.

| Before | After |
| --- | --- |
| `Pharaonic\Hijri\Support\HijriAdjustment` | `Pharaonic\Hijri\Services\Business\AdjustmentService` |
| `Pharaonic\Hijri\Support\JulianDay` | `Pharaonic\Hijri\Services\Business\JulianDayService` |

Update the imports:

```php title="bootstrap.php"
use Pharaonic\Hijri\Services\Business\AdjustmentService;

AdjustmentService::set(0);
AdjustmentService::get(); // 0
```

### Upgrading to 8.3.6

A `Hijri` instance now holds the real date and time, and reads it in the Hijri calendar.

- `getTimestamp()`, `rawFormat()`, `toISOString()`, `toJSON()` and `json_encode()` give the Gregorian date. `format()`, `isoFormat()`, `toDateString()` and `(string)` still print the Hijri date.
- Comparisons and differences with other dates (`eq()`, `lt()`, `diffInDays()`...) are now right; before, they were about 579 years off.
- Date math follows the Hijri calendar: `addMonth()` from 29 Safar 1445 gives 29 Rabi' Al-Awwal.
- `toGregorian()` returns the date of the instance, also after date math, and no longer throws.

If your code passed a `Hijri` instance to something that reads it with `format('Y-m-d')`, such as a database column, pass `toGregorian()` instead:

```php title="index.php"
$hijri = Carbon::parse('2024-03-11')->toHijri();

$hijri->format('Y-m-d');                // "1445-09-01"
$hijri->toGregorian()->format('Y-m-d'); // "2024-03-11"
```

### Upgrading to 8.3.4

`fromHijri()` and `parseHijri()` use the same leap years as `toHijri()`. Dates in years such as 1426 and 1456 used to come out one day early, and the 30th of Dhu Al-Hijjah was rejected in some leap years. If you stored Gregorian dates converted from those years, check them again.

### Upgrading to 8.3.2

Carbon 3 is supported: `nesbot/carbon` accepts `^2.62.1 || ^3.0`. Nothing changes in your code.

### Upgrading to 8.3.1

Carbon `2.62.1` or later is required: Hijri month names rely on Carbon's `AbstractTranslator`, and older Carbon releases fail on PHP 8.3.

:::info Other releases
8.3.3 and 8.3.5 need no changes to your code.
:::
