# PHP benchmark examples

These original examples use the Source A API. Run them in a PHP CLI script or test with Composer autoloading.

## Compare two ways to extract IDs

Build the input once and verify both implementations before measuring. The loop and the built-in function
each process the same 1,000 records per call.

```php
use function DragonCode\Benchmark\bench;

$records = array_map(static fn (int $id) => ['id' => $id], range(1, 1000));
$loop = static function () use ($records): array {
    $ids = [];
    foreach ($records as $record) {
        $ids[] = $record['id'];
    }

    return $ids;
};
$column = static fn () => array_column($records, 'id');

if ($loop() !== $column()) {
    throw new LogicException('The extracted IDs differ.');
}

$benchmark = bench()->warmup(5)->iterations(200)->compare(loop: $loop, column: $column);
$rows = $benchmark->toData();
$benchmark->toConsole();
```

Expect 200 samples per case. Printing the table reuses them. Read `$rows['column']->p50->time` for the
unrounded median in milliseconds. Compare the two `p95->time` values separately. The case with the
lowest median can still have the higher p95.

## Apply a budget to both cases

Continue with the same instance. Replace these illustrative ceilings with the actual requirements.

```php
$benchmark->toAssert()
    ->toBeP50Time(till: 1.0)
    ->toBeP95Time(till: 2.0)
    ->toBeMaxTime(till: 5.0);
```

For an optional regression test, set `$baselineDirectory` to the project's persistent snapshot directory.
Keep the call on a stable line in the test. The first run can create files. A saved median of 2 ms allows
up to 2.2 ms here.

```php
$benchmark->snapshots(directory: $baselineDirectory)
    ->toAssert()
    ->toBeRegressionTime(max: 10);
```

## Prepare a fresh iterator for every call

Counting consumes the iterator. Return a new one from the setup hook so its construction stays outside the timer.
The first argument to the timed closure is the round number, even when only the iterator is needed.

```php
use function DragonCode\Benchmark\bench;

$times = [];
$rows = bench()->warmup(2)->iterations(3)
    ->beforeEach(static fn () => new ArrayIterator(range(1, 1000)))
    ->afterEach(static function (string $key, int $round, float $ms) use (&$times) {
        $times[$key][$round] = $ms;
    })
    ->compare(['consume' => static fn (int $round, ArrayIterator $items) => iterator_count($items)])
    ->toData();

if (array_keys($times['consume']) !== [1, 2, 3, 4, 5] || $rows['consume']->sampleCount !== 3) {
    throw new LogicException('Unexpected warmup or sample count.');
}
```

The hook sees five durations. Only rounds 3 through 5 contribute to p50, p95 and max.
