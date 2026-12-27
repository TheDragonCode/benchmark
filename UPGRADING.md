# Upgrading

## From 4 to 5

The [quick start](README.md) shows the current API. Replace `Benchmark::make()` with `bench()` or `new Benchmark()`.
Back up your existing `.snap` files before running regression checks with this release.

### Requirements and integration

- The minimum PHP version rises from 8.2 to 8.3 (`^8.3`). Enable `ext-mbstring` for native `mb_str_pad()`.
- The package no longer requires `symfony/polyfill-php85`. Declare it in your project if another part of your code relies on it.
- For contributors, the minimum development versions are Pest 4.7.8, Laravel Pint 1.33 and `llm/skills` 1.23.1.
  Pest 3 support and the direct development dependency on `symfony/var-dumper` have been removed.
- Remove constructor injections such as `runner:`, `view:`, `callbacks:`, `collector:`, `result:`, `transformer:`, `deviation:` and `snapshot:`.
  Use the public hooks, `snapshots()` and result methods. Tests that inject old services or inspect their private state need updating.
- Pass closures directly or as a single array. An invalid entry rejects the whole registration.
  `ValueIsNotCallableException` still extends `TypeError` and now uses the standard exception constructor.

### Update hooks and shared state

The runner used to finish all calls for A before starting B. It now runs `before($name)` for all cases in registration order,
then one call per case per round, then every `after($name)` in registration order.
With A and B, three measured rounds run `AB → BA → AB`. The first measured round starts with A regardless of warm-up.

State created in `before('A')` can still exist when `before('B')` runs. Keep resources keyed by case or create and release
them in `beforeEach` and `afterEach`. Both run during warm-up too. Exceptions stop the run, including any remaining hooks.

- `beforeEach($name, $iteration)` supplies the **second** argument to `callback($iteration, $prepared)`.
  The one-based round number includes warm-up and is shared by every case in a round.
- Remove the fourth argument `$memory` from `afterEach`. It now receives `($name, $iteration, $time)` with unrounded milliseconds.
- The library no longer measures RAM or forces garbage collection before a call. Remove `disableProgressBar()` and `round()`.
  Only `toConsole()` produces output. It writes one final table or the empty-case message to `stdout`, with no progress bar.

### Replace averages and deviations

If you used `deviations(4)->iterations(100)` and read `$results['sum']->avg->time`, decide what you want to measure.
For 400 individual samples of a typical call and its slower tail, use the following script next to `vendor/`.

```php
<?php

use function DragonCode\Benchmark\bench;

require __DIR__ . '/vendor/autoload.php';

$benchmark = bench()->iterations(400)
    ->beforeEach(static fn () => range(1, 1000))
    ->compare(sum: static fn (int $iteration, array $values) => array_sum($values));

$row = $benchmark->toData()['sum'];
$medianMs = $row->p50->time;
$tailMs = $row->p95->time;

$benchmark->snapshots(directory: __DIR__ . '/.benchmarks-p50')->toAssert()
    ->toBeP95Time(till: 50)
    ->toBeRegressionTime(max: 15);
```

`deviations()` used to repeat whole runs. A single set of 400 calls measures the distribution of individual durations.
It cannot tell you how much separate runs differ. To study that variation, run independent benchmarks and compare their results.

| In 4.x                                                                                  | How to migrate to 5.x                                                                                  |
| --------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| `avg` and `toBeAvgTime()`                                                               | Use `p50` and `toBeP50Time()` for typical latency. Recalibrate thresholds against the median.          |
| `max` and `toBeMaxTime()`                                                               | Recheck limits. The maximum now includes every measured pause.                                         |
| `min`, `total`, `toBeMinTime()`, `toBeTotalTime()`                                      | Removed. Use `afterEach` to collect individual times if needed, excluding the warm-up rounds yourself. |
| `deviation`, `DeviationData`, `DeviationsNotCalculatedException`, `toBeDeviationTime()` | Removed. Use `p95` and `toBeP95Time()` for slow calls within a run.                                    |
| `MetricData::$memory`                                                                   | Removed. `MetricData` now exposes only `time` in milliseconds.                                         |

Remove all six memory checks — `toBeMinMemory()`, `toBeMaxMemory()`, `toBeAvgMemory()`, `toBeTotalMemory()`,
`toBeDeviationMemory()` and `toBeRegressionMemory()`.

Version 4.x trimmed 10% at each end for samples of at least ten calls. Version 5.x uses every call after warm-up.
`sampleCount` gives the number of such calls. Rankings use the unrounded median, with ties in registration order.
For machine-readable results, use `toData()`. Console units now vary per cell and display three decimal places.

### Rebuild regression baselines

`toBeRegressionTime(max: 15)` now allows a 15% increase over a saved **median**. A serialized 4.x average cannot supply that median.
The separate 50 ms limit above applies to `p95`. Choose both limits from representative runs on your target environment.

1. Keep the 4.x backup. Select a fresh, writable directory such as `.benchmarks-p50` in the example.
   Creating snapshots requires filesystem support for hard links. Existing files are never automatically rewritten or deleted.
2. Run a known-good revision with the new benchmark code, representative inputs and the same working directory you will use in continuous integration (CI).
   The first regression check creates each missing baseline without comparing that case.
3. Review the generated files. For a call on line 30 of `tests/Speed.php` with key `sum`, the default path is
   `./.benchmarks/tests/Speed_30/sum.snap`. Some keys, including names with path separators, are encoded as hashes.
   Changing the directory, calling file, line or case key can select a new baseline.
4. Verify that every expected case has a version 1 JSON snapshot with `metric` set to `p50`, `unit` to `ms`,
   `method` to `type7` and a plausible `time`. Repeat the run from the same call site and confirm the files stay unchanged.
5. Review the diff before committing these baselines. Check CI for unexpected new files,
   since a missing file starts a baseline and can hide a regression.

An incompatible, unreadable or damaged snapshot raises `RuntimeException`. Keep it for investigation.
A failed time limit raises `AssertionError`. To replace a baseline deliberately, keep a backup and repeat the steps above.

## From 3 to 4

### High Impact Changes

#### The `start` Method Renamed To `make`

The static factory method `start` has been renamed to `make`:

```php
// Before
Benchmark::start()

// After
Benchmark::make()
```

#### The `prepare` Method Renamed To `beforeEach`

The `prepare` method has been renamed to `beforeEach`:

```php
// Before
Benchmark::start()
    ->prepare(function (string $name, int $iteration) {
        // ...
    })

// After
Benchmark::make()
    ->beforeEach(function (string $name, int $iteration) {
        // ...
    })
```

#### The `compare` Method No Longer Outputs Results Directly

The `compare` method now returns `static` instead of `void`. To get results, you must explicitly call one of the output methods:

- `toConsole()` — prints the result table to the console
- `toData()` — returns an array of `ResultData` objects
- `toAssert()` — returns an `AssertService` instance for assertions

```php
// Before
Benchmark::start()
    ->compare(
        fn () => /* ... */,
        fn () => /* ... */,
    );

// After
Benchmark::make()
    ->compare(
        fn () => /* ... */,
        fn () => /* ... */,
    )
    ->toConsole();
```

#### The `withoutData` Method Has Been Removed

The `withoutData` method has been removed without replacement.

#### Fluent Methods Now Return `static` Instead Of `self`

All fluent methods (`iterations`, `round`, `beforeEach`, `afterEach`, `before`, `after`, `compare`, `toConsole`) now return `static` instead of `self` for better extensibility.

### Medium Impact Changes

#### The `Transformer` Contract Has Been Removed

The `DragonCode\Benchmark\Contracts\Transformer` interface has been removed. If you implemented this interface, use the new `ResultTransformer` class instead.

#### The `ValueIsNotCallableException` Constructor Changed

The exception now accepts a `mixed` value (the actual object) instead of a `string` type name:

```php
// Before
throw new ValueIsNotCallableException(gettype($value));

// After
throw new ValueIsNotCallableException($value);
```

#### Dependencies Changed

- Removed `dragon-code/support` dependency
- Removed `symfony/console` dependency
- Added `symfony/polyfill-php85` dependency

If your project relied on `dragon-code/support` or `symfony/console` being pulled in transitively, you must now require them directly.

### Low Impact Changes

#### Renamed Service Classes

All service classes now have a `Service` suffix:

| Before (3.x)                | After (4.x)                        |
| --------------------------- | ---------------------------------- |
| `Services\Arr`              | Removed                            |
| `Services\MeasurementError` | `Services\MeasurementErrorService` |
| `Services\Memory`           | `Services\MemoryService`           |
| `Services\Runner`           | `Services\RunnerService`           |
| `Services\View`             | `Services\ViewService`             |

#### Renamed View Classes

All view classes now have a `View` suffix:

| Before (3.x)       | After (4.x)            |
| ------------------ | ---------------------- |
| `View\ProgressBar` | `View\ProgressBarView` |
| `View\Table`       | `View\TableView`       |

#### Renamed Transformer Classes

The old transformer classes (`Base`, `Separator`, `Stats`, `Times`, `Transformer`, `Winner`) have been removed and replaced with a single `ResultTransformer` class.

#### The `ArrayService` Class Has Been Removed

The `DragonCode\Benchmark\Services\Arr` class has been removed without replacement.

#### New `Data` Classes

New DTO classes have been introduced:

- `DragonCode\Benchmark\Data\ResultData`
- `DragonCode\Benchmark\Data\MetricData`

#### New Callback Methods

New lifecycle callback methods have been added:

- `before(Closure $callback)` — called once before each named callback group
- `after(Closure $callback)` — called once after each named callback group
- `afterEach(Closure $callback)` — called after each iteration

#### The `ram` Terminology Replaced With `memory`

All internal references to `ram` have been renamed to `memory` for consistency.

#### The `assert` Method Renamed to `toAssert`

The `assert` method has been renamed to `toAssert` and now returns an `AssertService` instance instead of `static`.
