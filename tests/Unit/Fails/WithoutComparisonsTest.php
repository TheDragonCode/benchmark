<?php

declare(strict_types=1);

test('the empty console message goes to stdout only', function () {
    expect(benchmarkOutput('bench()->compare([])->toConsole();'))
        ->toBe(['[INFO] No comparisons were made.' . PHP_EOL, '']);
});

test('empty assertions fail silently and allow registration afterwards', function () {
    expect(benchmarkOutput(<<<'PHP'
        $b = bench()->compare([]);
        try {
            $b->toAssert();
            exit(2);
        } catch (DragonCode\Benchmark\Exceptions\NoComparisonsException $e) {
            if (! $e instanceof RuntimeException) exit(3);
        }
        $b->compare(fn () => null)->toAssert()->toBeMaxTime();
        PHP))->toBe(['', '']);
});
