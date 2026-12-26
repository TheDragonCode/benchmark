<?php

declare(strict_types=1);

use Tests\Fixtures\TimedBenchmark;

test('type 7 uses the complete sample, independent of order', function (array $values, float $p50, float $p95, float $max) {
    foreach ([$values, array_reverse($values)] as $times) {
        $seen = [];
        $row  = TimedBenchmark::withTimes([$times])
            ->afterEach(function ($key, $i, $time) use (&$seen) {
                $seen[] = $time;
            })->toData()[0];

        expect($seen)->toEqual($times)
            ->and($row->sampleCount)->toBe(count($times))
            ->and($row->p50->time)->toEqualWithDelta($p50, 1e-9)
            ->and($row->p95->time)->toEqualWithDelta($p95, 1e-9)
            ->and($row->max->time)->toBe($max);
    }
})->with([
    [[0], 0, 0, 0],
    [[7], 7, 7, 7],
    [[1, 3], 2, 2.9, 3],
    [[4, 1, 3, 2], 2.5, 3.85, 4],
    [[1, 1, 1, 9, 10], 1, 9.8, 10],
    [range(1, 10), 5.5, 9.55, 10],
    [range(1, 20), 10.5, 19.05, 20],
    [[...array_fill(0, 99, 1), 500], 1, 1, 500],
    [[...array_fill(0, 95, 1), ...array_fill(0, 5, 500)], 1, 25.95, 500],
    [[...array_fill(0, 94, 1), ...array_fill(0, 6, 500)], 1, 500, 500],
    [(require __DIR__ . '/../../Fixtures/CollectorFixture.php')[0], 19.28901234, 113.33901234, 113.78901234],
    [(require __DIR__ . '/../../Fixtures/DeviationCollectorFixture.php')[0], 20.28901234, 115.83901234, 116.78901234],
]);
