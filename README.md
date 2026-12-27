# Benchmark

<picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=dark&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg">
    <img src="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=light&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg" alt="Benchmark">
</picture>

[![Stable Version][badge_stable]][link_packagist] [![Total Downloads][badge_downloads]][link_packagist] [![GitHub Workflow Status][badge_build]][link_build] [![License][badge_license]][link_license]

> Compare PHP functions by median time, 95th percentile and longest call.

Run `composer require dragon-code/benchmark --dev` with PHP 8.3 or later in the 8.x series and `ext-mbstring`.
Save this example as `compare.php` next to `vendor/` and run `php compare.php`.

```php
<?php

use function DragonCode\Benchmark\bench;

require __DIR__ . '/vendor/autoload.php';

$add = static fn (int $sum, int $value): int => $sum + $value;
$benchmark = bench()->warmup(count: 2)->iterations(count: 100)
    ->beforeEach(static fn (int|string $name, int $iteration) => range(1, 1000 + $iteration))
    ->compare(
        sum: static fn (int $iteration, array $values) => array_sum($values),
        reduce: static fn (int $iteration, array $values) => array_reduce($values, $add, 0),
    );

$benchmark->toConsole();
```

One run produced this table on standard error (stderr). Your timings will vary.

```text
+-------+-----------+-----------+
| #     | sum       | reduce    |
+-------+-----------+-----------+
| n     | 100       | 100       |
| p50   | 3.100 µs  | 28.900 µs |
| p95   | 4.700 µs  | 44.450 µs |
| max   | 11.400 µs | 69.600 µs |
+-------+-----------+-----------+
| order | 1         | 2         |
+-------+-----------+-----------+
```

Both cases sum the same numbers per round. Array creation happens outside the timer.

| Guide | What it covers |
| --- | --- |
| [Results](#reading-the-table) | Percentiles, pauses and units |
| [Callbacks](#cases-and-hooks) | Inputs, warm-up and execution order |
| [Checks](#checking-results) | Reusing results and setting limits |
| [Upgrading from 4.x to 5.x](UPGRADING.md#from-4-to-5) | API changes and replacing old baselines |

## Reading the table

| Row | Meaning |
| --- | --- |
| `n` | Number of measured calls per case, excluding warm-up. Available as `sampleCount`. |
| `p50` | Median. For an even count, the mean of the two middle times. |
| `p95` | Estimated 95th percentile. Roughly 5% of calls fall above it, depending on ties and sample size. |
| `max` | Longest measured call, including any pause during that call. |
| `order` | Rank by unrounded `p50`, fastest first. Ties follow registration order. |

Columns stay in registration order. Each time cell uses `ns`, `µs`, `ms` or `s`, switching at 1 µs, 1 ms and 1 s.
Times round half up to three decimals. A rounded `1000.000` moves up one unit if possible. Timer overhead can dominate short calls.

The calculation uses every measured call. For sorted times `x` indexed from zero, type 7 interpolation uses
`h = (n − 1) × q` with `q = 0.50` or `0.95`. Start at `x[floor(h)]` and move the fractional part of `h`
towards `x[ceil(h)]`. The interpolated time may fall between two observations.

Consider 100 calls that each take 1 ms except for a few that take 500 ms.

| Calls taking 500 ms | p50 | p95 | max |
| ---: | ---: | ---: | ---: |
| 1 | 1 ms | 1 ms | 500 ms |
| 5 | 1 ms | 25.95 ms | 500 ms |
| 6 | 1 ms | 500 ms | 500 ms |

Only `max` reveals the single pause. It cannot explain the cause or predict a future upper bound.
With few samples, one observation can move `p95` substantially. With one sample, all three times are equal.

## Cases and hooks

`bench()`, `new DragonCode\Benchmark\Benchmark()` and `DragonCode\Benchmark\Benchmark::make()` each create a fresh benchmark.
Pass closures as positional, named or mixed arguments, or as one array. For example, `compare($a, bar: $b)`
and `compare([0 => $a, 'bar' => $b])` register the same keys. Reusing a key replaces its closure in place.
Numeric keys stay intact. An invalid array entry throws `ValueIsNotCallableException` and leaves earlier cases intact.

The default is 100 measured rounds and no warm-up. `warmup()` selects one warm-up round.
Both `iterations($count)` and `warmup($count)` normalize the count with `max(1, abs($count))`, so `warmup(0)` also selects one.

| Step | When it runs |
| --- | --- |
| `before($name)` | Once per case in registration order, before any rounds |
| `beforeEach($name, $iteration)` | Before every call, including warm-up. Its return value becomes `$prepared`. |
| `callback($iteration, $prepared)` | Once per case per round. Only this call is timed. The default input is `null`. |
| `afterEach($name, $iteration, $time)` | After each call, including warm-up, with the unrounded time in milliseconds |
| `after($name)` | Once per case in registration order, after all rounds |

Hooks are optional. Closures may omit trailing parameters. Use `beforeEach` and `afterEach` to isolate calls.
An exception stops the run and propagates to the caller. The next attempt starts from the first round.

For A, B and C, `warmup(2)->iterations(3)` runs `ABC → BCA` on rounds 1–2 and `ABC → BCA → CAB` on rounds 3–5.
Rotation restarts after warm-up. The iteration number continues, and each case contributes three measurements.

## Checking results

Append this to `compare.php`. The first call to `toData()`, `toConsole()` or `toAssert()` runs the benchmark.
All three reuse the completed run. Each `toConsole()` prints the table once.

```php
$row = $benchmark->toData()['sum'];
$typicalMs = $row->p50->time;

$benchmark->snapshots(directory: __DIR__ . '/.benchmarks')->toAssert()
    ->toBeP50Time(from: 0, till: 10)
    ->toBeP95Time(till: 50)
    ->toBeMaxTime(till: 100)
    ->toBeRegressionTime(max: 15);
```

`toData()` returns immutable `ResultData` objects keyed by case. Read `p50->time`, `p95->time` and `max->time` in unrounded milliseconds.
Choose limits in milliseconds for your workload. Each check covers every case and throws `AssertionError` on failure.
Both `from` and `till` are inclusive and optional. The default lower bound is zero, with no upper bound.

`toBeRegressionTime(max: 15)` allows **15% growth in p50**. With a 100 ms baseline, this check passes at 115 ms and fails at 116 ms.
A zero baseline only accepts zero. The six pauses above leave the median unchanged but fail `toBeP95Time(till: 50)`.

The first regression check creates a missing `.snap` file per case. Later checks read it without updating it.
The default directory is `./.benchmarks`. The calling file, line and case key identify the baseline.
Creation requires a writable filesystem with hard links. [Review new baselines before using them in continuous integration (CI)](UPGRADING.md#rebuild-regression-baselines).

Changing cases, counts or hooks triggers a fresh run on the next read. `snapshots()` redirects future `toAssert()` calls without rerunning cases.
With no cases, `toData()` returns `[]`, `toConsole()` prints `[INFO] No comparisons were made.` and `toAssert()` throws `NoComparisonsException`.

## License

[MIT](LICENSE)

[badge_build]: https://img.shields.io/github/actions/workflow/status/TheDragonCode/benchmark/tests.yml?style=flat-square
[badge_downloads]: https://img.shields.io/packagist/dt/dragon-code/benchmark.svg?style=flat-square
[badge_license]: https://img.shields.io/packagist/l/dragon-code/benchmark.svg?style=flat-square
[badge_stable]: https://img.shields.io/github/v/release/TheDragonCode/benchmark?label=stable&style=flat-square
[link_build]: https://github.com/TheDragonCode/benchmark/actions
[link_license]: LICENSE
[link_packagist]: https://packagist.org/packages/dragon-code/benchmark
