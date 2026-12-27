<?php

declare(strict_types=1);

test('each time cell chooses a unit and rounds half up', function (float $ms, string $display) {
    [$table, $err] = benchmarkOutput('TimedBenchmark::withTimes([[' . json_encode($ms) . ']])->toConsole();');

    expect($err)->toBe('')->and(substr_count($table, $display . ' |'))->toBe(3)
        ->and(substr_count($table, PHP_EOL))->toBe(10);
})->with([
    [0, '0.000 ns'],
    [0.000042, '42.000 ns'],
    [0.0009999995, '1.000 µs'],
    [0.001, '1.000 µs'],
    [0.012345, '12.345 µs'],
    [0.9999999, '1.000 ms'],
    [1, '1.000 ms'],
    [1.2345, '1.235 ms'],
    [999.9999, '1.000 s'],
    [1000, '1.000 s'],
    [999999.9, '1000.000 s'],
]);

test('a single column can use three different units', function () {
    [$table, $err] = benchmarkOutput(<<<'PHP'
        TimedBenchmark::withTimes([[...array_fill(0, 94, 0.000042), ...array_fill(0, 5, 0.012345), 1200]])->toConsole();
        PHP);

    expect($err)->toBe('')->and($table)->toContain('| p50   | 42.000 ns', '| p95   | 12.345 µs', '| max   | 1.200 s');
});
