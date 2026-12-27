<?php

declare(strict_types=1);

test('each console request writes one table to stdout and reuses the same measurement', function () {
    [$out, $err] = benchmarkOutput(<<<'PHP'
        $count = 0;
        $b = TimedBenchmark::withTimes(require 'tests/Fixtures/CollectorFixture.php')
            ->afterEach(function () use (&$count) { $count++; });
        $b->toConsole();
        $b->toData();
        $b->toConsole();
        echo $count;
        PHP);

    expect($out)->toBe(str_repeat(expectedTable('collector'), 2) . '20')->and($err)->toBe('');
});

test('rank uses raw medians, breaks ties by registration, and preserves column names', function () {
    expect(benchmarkOutput(<<<'PHP'
        TimedBenchmark::withTimes([
            0 => [1.0004, 1.0004, 1.0004],
            '#' => [1.0001, 1.0001, 1.0001],
            'Быстро' => [2, 2, 10],
            'длинное название' => [2, 2, 2],
        ])->toConsole();
        PHP))->toBe([expectedTable('names'), '']);
});

test('each terminal method can start a single shared run', function (string $first) {
    [$out, $err] = benchmarkOutput('$first = ' . var_export($first, true) . ';' . <<<'PHP'
        $calls = 0;
        $b = TimedBenchmark::withTimes(require 'tests/Fixtures/CollectorFixture.php')
            ->beforeEach(function () use (&$calls) { $calls++; });
        $b->$first();
        $b->toAssert()->toBeP50Time(till: 20)->toBeP95Time(till: 114)->toBeMaxTime(till: 114);
        $b->toData();
        $b->toConsole();
        echo $calls;
        PHP);

    expect($out)->toBe(str_repeat(expectedTable('collector'), $first === 'toConsole' ? 2 : 1) . '20')
        ->and($err)->toBe('');
})->with(['toData', 'toConsole', 'toAssert']);
