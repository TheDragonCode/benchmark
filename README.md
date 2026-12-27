# Benchmark

<picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=dark&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg">
    <img src="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=light&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg" alt="Benchmark">
</picture>

[![Stable Version][badge_stable]][link_packagist] [![Total Downloads][badge_downloads]][link_packagist] [![GitHub Workflow Status][badge_build]][link_build] [![License][badge_license]][link_license]

> Compare PHP functions by median time, 95th percentile and longest call.

[API](#api) · [Quick start](#quick-start) · [Results](#reading-the-table) · [Assertions](#checking-results) ·
[Upgrading from 4.x to 5.x](UPGRADING.md#from-4-to-5)

## API

| Method | What it does |
| --- | --- |
| `bench()` or `Benchmark::make()` | Creates a new `DragonCode\Benchmark\Benchmark` instance. |
| `warmup(int $count = 1)` | Adds rounds excluded from the results. **Off by default.** `warmup()` adds one round. |
| `iterations(int $count)` | Sets the number of measured calls per case. **Defaults to 100.** |
| `compare(...$callbacks)` | Registers closures by name, by position or as one array. Names become column headers. |
| `before(Closure $callback)` | Calls `$callback($name)` once per case before all rounds. |
| `beforeEach(Closure $callback)` | Passes the return value of `$callback($name, $iteration)` to the case as `$prepared`. |
| `afterEach(Closure $callback)` | Calls `$callback($name, $iteration, $time)` after each call. `$time` is in ms. |
| `after(Closure $callback)` | Calls `$callback($name)` once per case after all rounds. |
| `toConsole()` | Prints the [results table](#reading-the-table) to stderr on each call. |
| `toData()` | Returns an array of immutable `ResultData` objects keyed by case. |
| `toAssert()` | Returns an `AssertService` for [chained assertions](#checking-results). |
| `snapshots(string $directory)` | Sets the regression baseline directory. Defaults to `./.benchmarks`. |

<details id="cases-and-hooks">
<summary>Round counts, case keys and hook execution order</summary>

- `warmup` and `iterations` use `max(1, abs($count))`. Omit `warmup()` to skip warm-up. `warmup(0)` runs one round.
- Only the case closure `($iteration, $prepared)` is timed. Without `beforeEach`, `$prepared` is `null`.
  Hooks are optional. Closures can omit trailing arguments.
- `compare($a, bar: $b)` and `compare([0 => $a, 'bar' => $b])` register the same keys.
  Numeric keys stay intact. Reusing a key replaces its closure in place.
  An invalid entry rejects the entire array with `ValueIsNotCallableException` and leaves existing cases intact.
- `before` and `after` follow registration order. `beforeEach` and `afterEach` also run during warm-up.
- With `warmup(2)->iterations(3)`, cases A, B and C run as `ABC → BCA` in rounds 1–2 and `ABC → BCA → CAB` in rounds 3–5.
  Rotation restarts after warm-up. The iteration number continues.
- Exceptions stop the run and propagate to the caller. The next attempt starts from the first round.

</details>

## Quick start

Requires PHP `^8.3` and `ext-mbstring`.

```bash
composer require dragon-code/benchmark --dev
```

```php
<?php

use function DragonCode\Benchmark\bench;

require __DIR__ . '/vendor/autoload.php';

$add = static fn (int $sum, int $value): int => $sum + $value;

$benchmark = bench()
    ->warmup(2)
    ->iterations(100)
    ->beforeEach(static fn () => range(1, 1000))
    ->compare(
        sum: static fn ($iteration, $values) => array_sum($values),
        reduce: static fn ($iteration, $values) => array_reduce($values, $add, 0),
    );

$benchmark->toConsole();
```

Each case runs 102 times. Only the last 100 count toward the results. `beforeEach()` builds the array outside the timer.

## Reading the table

The first call to `toConsole()`, `toData()` or `toAssert()` runs the benchmark.
All three reuse the results until you change cases, counts or hooks.

| Row | sum | reduce | Meaning |
| --- | ---: | ---: | --- |
| `n` | 100 | 100 | Measured calls per case, excluding warm-up (`sampleCount`) |
| `p50` | 3.700 µs | 28.400 µs | Median time |
| `p95` | 3.900 µs | 43.420 µs | Estimated 95th percentile |
| `max` | 16.200 µs | 45.200 µs | Longest call, including pauses |
| `order` | 1 | 2 | Rank by unrounded median, fastest first. Ties follow registration order. |

```php
$row = $benchmark->toData()['sum'];
$medianMs = $row->p50->time;
```

`p50->time`, `p95->time`, `max->time` and `$time` in `afterEach` use unrounded milliseconds.

<details>
<summary>Percentiles, display units and empty results</summary>

- Both percentiles use every measured call. Type 7 interpolates linearly at position `(n − 1) × q` in the sorted
  sample, counting from zero, with `q = 0.50` or `0.95`. For even counts, `p50` averages the two middle times.
- With 99 calls at 1 ms and one at 500 ms, only `max` shows the pause. With six such pauses in 100 calls,
  `p95` reaches 500 ms while `p50` stays at 1 ms. With one sample, all three times are equal.
- Columns follow registration order. Each cell rounds half up to three decimals in `ns`, `µs`, `ms` or `s`.
  A rounded `1000.000` moves up one unit if possible. Timer overhead can dominate short calls.
- With no cases, `toData()` returns `[]`, `toConsole()` prints `[INFO] No comparisons were made.`
  and `toAssert()` throws `NoComparisonsException`.

</details>

## Checking results

```php
$benchmark->snapshots(__DIR__ . '/.benchmarks')->toAssert()
    ->toBeP50Time(from: 0, till: 10) // Median between 0 and 10 ms
    ->toBeP95Time(till: 50)          // 95th percentile up to 50 ms
    ->toBeMaxTime(till: 100)         // Longest call up to 100 ms
    ->toBeRegressionTime(max: 15);   // Median up to 15% above the saved baseline
```

Each check applies to every case and throws `AssertionError` on failure.
Time limits are inclusive. `from` defaults to 0 ms and `till` defaults to no upper limit.

Regression checks create missing `.snap` files per case and never overwrite them.
[Review new baselines before using them in CI](UPGRADING.md#rebuild-regression-baselines).

<details>
<summary>Regression limits and snapshot files</summary>

- With a 100 ms baseline, `max: 15` allows 115 ms and rejects 116 ms. A zero baseline only accepts zero.
- The calling file, line and case key identify each baseline. Creation requires a writable filesystem with hard links.
- `snapshots()` changes the directory for future `toAssert()` calls without rerunning the benchmark.

</details>

## License

[MIT](LICENSE)

[badge_build]: https://img.shields.io/github/actions/workflow/status/TheDragonCode/benchmark/tests.yml?style=flat-square
[badge_downloads]: https://img.shields.io/packagist/dt/dragon-code/benchmark.svg?style=flat-square
[badge_license]: https://img.shields.io/packagist/l/dragon-code/benchmark.svg?style=flat-square
[badge_stable]: https://img.shields.io/github/v/release/TheDragonCode/benchmark?label=stable&style=flat-square
[link_build]: https://github.com/TheDragonCode/benchmark/actions
[link_license]: LICENSE
[link_packagist]: https://packagist.org/packages/dragon-code/benchmark
