<?php

declare(strict_types=1);

use DragonCode\Benchmark\Services\AssertService;
use Tests\Fixtures\TimedBenchmark;

test('all metrics accept inclusive limits in milliseconds', function (string $method, float $ms) {
    $assert = TimedBenchmark::withTimes([[1, 3], [3, 1]])->toAssert();

    expect($assert)->toBeInstanceOf(AssertService::class)
        ->and($assert->$method(from: $ms)->$method(till: $ms)->$method($ms, $ms)->$method())->toBe($assert);
})->with([
    ['toBeP50Time', 2.0], ['toBeP95Time', 2.9], ['toBeMaxTime', 3.0],
]);

test('interpolated times accept inclusive decimal limits', function (string $method, array $times, array $limits) {
    $assert = TimedBenchmark::withTimes([$times])->toAssert();

    expect($assert->$method(...$limits))->toBe($assert);
})->with([
    'p95 upper limit' => ['toBeP95Time', [...array_fill(0, 95, 1), ...array_fill(0, 5, 500)], ['till' => 25.95]],
    'p50 upper limit' => ['toBeP50Time', [0.1, 0.2], ['till' => 0.15]],
    'p50 lower limit' => ['toBeP50Time', [0.2, 0.7], ['from' => 0.45]],
]);

test('a small difference beyond either decimal limit still fails', function () {
    $assert = TimedBenchmark::withTimes([[0.1, 0.2]])->toAssert();

    expect(fn () => $assert->toBeP50Time(till: 0.15 - 1e-10))->toThrow(AssertionError::class)
        ->and(fn () => $assert->toBeP50Time(from: 0.15 + 1e-10))->toThrow(AssertionError::class);
});

test('limits use raw times and identify the failing key', function (string $method, string $metric, bool $lower) {
    $bad    = $lower ? 1.0001 : 1.0004;
    $assert = TimedBenchmark::withTimes(['good' => [1.0002], 'second' => [$bad]])->toAssert();

    try {
        $lower ? $assert->$method(from: 1.0002) : $assert->$method(till: 1.0002);
        test()->fail('Expected a limit violation');
    } catch (AssertionError $e) {
        expect($e->getMessage())->toContain($metric, 'second', "$bad ms", '1.0002 ms');
    }
})->with([
    ['toBeP50Time', 'p50'], ['toBeP95Time', 'p95'], ['toBeMaxTime', 'max'],
])->with([true, false]);

test('assertions expose time metrics only', function () {
    $assert = TimedBenchmark::withTimes([[0]])->toAssert();

    expect($assert->toBeP50Time()->toBeP95Time()->toBeMaxTime())->toBe($assert);
    foreach (get_class_methods($assert) as $method) {
        expect($method)->not->toContain('Memory');
    }
});

test('ordinary checks reuse measurements without creating a snapshot directory', function () {
    $directory = sys_get_temp_dir() . '/benchmark-' . bin2hex(random_bytes(12));
    $calls     = 0;
    $b         = TimedBenchmark::withTimes([[1, 2, 3]])
        ->afterEach(function () use (&$calls) {
            $calls++;
        });
    $row = $b->toData()[0];

    $b->toAssert()->toBeMaxTime(till: 3);
    $b->snapshots($directory)->toAssert()->toBeP50Time(from: 2);
    $b->toAssert()->toBeP95Time();

    expect($calls)->toBe(3)
        ->and($b->toData()[0])->toBe($row)
        ->and(file_exists($directory))->toBeFalse();
});
