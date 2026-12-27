# Benchmark

<picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=dark&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg">
    <img src="https://banners.beyondco.de/Benchmark.png?pattern=topography&style=style_2&fontSize=100px&md=1&showWatermark=1&theme=light&packageManager=composer+require+--dev&packageName=dragon-code%2Fbenchmark&description=Simple+comparison+of+code+execution+speed+between+different+options&images=https%3A%2F%2Fwww.php.net%2Fimages%2Flogos%2Fnew-php-logo.svg" alt="Benchmark">
</picture>

[![Stable Version][badge_stable]][link_packagist] [![Total Downloads][badge_downloads]][link_packagist] [![GitHub Workflow Status][badge_build]][link_build] [![License][badge_license]][link_license]

> Compare PHP functions by median time, 95th percentile and longest call.

## Quick start

Requires PHP `^8.3` and `ext-mbstring`.

```bash
composer require dragon-code/benchmark --dev
```

```php
<?php

use function DragonCode\Benchmark\bench;

$benchmark = bench()
    ->warmup(2)
    ->iterations(100)
    ->beforeEach(static fn () => /* ... */)
    ->compare(
        foo: static fn ($iteration, $values) => /* ... */,
        bar: static fn ($iteration, $values) =>  /* ... */,
    );

$benchmark->toConsole();
```

## API

| Method                          | What it does                                                                                      |
| ------------------------------- | ------------------------------------------------------------------------------------------------- |
| `bench()` or `new Benchmark()`  | Creates a new benchmark.                                                                          |
| `warmup(int $count = 1)`        | Runs each case before measurement. Omit this call to skip warm-up.                                |
| `iterations(int $count)`        | Sets the number of measured calls per case. Defaults to 100.                                      |
| `compare(...$callbacks)`        | Registers the closures to compare, individually or as an array. Case names become column headers. |
| `before(Closure $callback)`     | Runs `$callback($name)` once per case before the benchmark starts.                                |
| `beforeEach(Closure $callback)` | Prepares input for each call with `$callback($name, $iteration)`.                                 |
| `afterEach(Closure $callback)`  | Reports each call's duration in milliseconds to `$callback($name, $iteration, $time)`.            |
| `after(Closure $callback)`      | Runs `$callback($name)` once per case after the benchmark finishes.                               |
| `toConsole()`                   | Prints the [results table](#reading-the-table) to `stdout`.                                       |
| `toData()`                      | Returns an array of immutable `ResultData` objects keyed by case.                                 |
| `toAssert()`                    | Returns an `AssertService` for [chained assertions](#checking-results).                           |
| `snapshots(string $directory)`  | Sets the directory for regression baselines. Defaults to `./.benchmarks`.                         |

Each case can accept `($iteration, $prepared)`, where `$prepared` is the value returned by `beforeEach()` or `null` if omitted.
Hook time is excluded from the results. `beforeEach()` and `afterEach()` also run during warm-up.

## Reading the table

The first call to `toConsole()`, `toData()` or `toAssert()` runs the benchmark.
All three reuse the results until you change cases, counts or hooks.

| Row     |       foo |       bar | Meaning                                                    |
| ------- | --------: | --------: | ---------------------------------------------------------- |
| `n`     |       100 |       100 | Measured calls per case, excluding warm-up (`sampleCount`) |
| `p50`   |  3.700 µs | 28.400 µs | Median time                                                |
| `p95`   |  3.900 µs | 43.420 µs | Estimated 95th percentile                                  |
| `max`   | 16.200 µs | 45.200 µs | Longest call, including pauses                             |
| `order` |         1 |         2 | Rank by median time, fastest first                         |

```php
$row = $benchmark->toData()['foo'];

$medianMs = $row->p50->time;
```

`toData()` returns all times in milliseconds. The console displays times in `ns`, `µs`, `ms` or `s`.

## Checking results

```php
$benchmark->snapshots(__DIR__ . '/.benchmarks')->toAssert()
    ->toBeP50Time(from: 0, till: 10) // Median between 0 and 10 ms
    ->toBeP95Time(till: 50)          // 95th percentile up to 50 ms
    ->toBeMaxTime(till: 100)         // Longest call up to 100 ms
    ->toBeRegressionTime(max: 15);   // Median up to 15% above the saved baseline
```

Each check applies to every case and throws `AssertionError` on failure. Checks write nothing to `stdout` or `stderr`.
Time limits are inclusive. `from` defaults to 0 ms and `till` defaults to no upper limit.

## License

[MIT](LICENSE)

[badge_build]: https://img.shields.io/github/actions/workflow/status/TheDragonCode/benchmark/tests.yml?style=flat-square
[badge_downloads]: https://img.shields.io/packagist/dt/dragon-code/benchmark.svg?style=flat-square
[badge_license]: https://img.shields.io/packagist/l/dragon-code/benchmark.svg?style=flat-square
[badge_stable]: https://img.shields.io/github/v/release/TheDragonCode/benchmark?label=stable&style=flat-square
[link_build]: https://github.com/TheDragonCode/benchmark/actions
[link_license]: LICENSE
[link_packagist]: https://packagist.org/packages/dragon-code/benchmark
