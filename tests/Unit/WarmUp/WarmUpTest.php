<?php

declare(strict_types=1);

use DragonCode\Benchmark\Benchmark;

use function DragonCode\Benchmark\bench;

test('normalizes explicit counts only', function (?int $iterations, ?int $warmup, int $samples, int $total) {
    $b = bench();
    if ($iterations !== null) {
        $b->iterations(count: $iterations);
    }
    if ($warmup !== null) {
        $b->warmup(count: $warmup);
    }

    $calls  = [];
    $result = $b->compare(function ($i) use (&$calls) {
        $calls[] = $i;
    })->toData();

    expect($calls)->toBe(range(1, $total))->and($result[0]->sampleCount)->toBe($samples);
})->with([
    [null, null, 100, 100],
    [0, 0, 1, 2],
    [-3, -2, 3, 5],
    [3, 1, 3, 4],
    [3, 5, 3, 8],
    [3, 10, 3, 13],
]);

test('warmup durations reach hooks but never reach the sample', function () {
    $b = new class extends Benchmark {
        protected function measure(Closure $callback, int $iteration, mixed $prepared): float
        {
            return $callback($iteration, $prepared);
        }
    };
    $times  = [];
    $result = $b->iterations(3)->warmup(2)
        ->afterEach(function ($key, $i, $time) use (&$times) {
            $times[] = $time;
        })
        ->compare(static fn ($i) => $i <= 2 ? 999.0 : 1.25)->toData()[0];

    expect($times)->toBe([999.0, 999.0, 1.25, 1.25, 1.25])
        ->and($result->sampleCount)->toBe(3)
        ->and($result->p50->time)->toBe(1.25)
        ->and($result->p95->time)->toBe(1.25)
        ->and($result->max->time)->toBe(1.25);
});
