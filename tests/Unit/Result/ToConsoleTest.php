<?php

declare(strict_types=1);

test('one table per request reuses the same measurement', function () {
    [$out, $err] = benchmarkOutput(<<<'PHP'
        $count = 0;
        $b = TimedBenchmark::withTimes(require 'tests/Fixtures/CollectorFixture.php')
            ->afterEach(function () use (&$count) { $count++; });
        $b->toConsole();
        $b->toData();
        $b->toConsole();
        echo $count;
        PHP);

    expect($out)->toBe('20')->and($err)->toBe(str_repeat(expectedTable('collector'), 2));
});

test('rank uses raw medians, breaks ties by registration, and preserves column names', function () {
    expect(benchmarkOutput(<<<'PHP'
        TimedBenchmark::withTimes([
            0 => [1.0004, 1.0004, 1.0004],
            '#' => [1.0001, 1.0001, 1.0001],
            'Быстро' => [2, 2, 10],
            'длинное название' => [2, 2, 2],
        ])->toConsole();
        PHP))->toBe(['', expectedTable('names')]);
});
