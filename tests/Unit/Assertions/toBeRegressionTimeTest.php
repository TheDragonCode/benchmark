<?php

declare(strict_types=1);

use Tests\Fixtures\snapshots\Snapshots;
use Tests\Fixtures\TimedBenchmark;

beforeEach(function () {
    $this->snapshots = new Snapshots;
    $this->check     = fn (array $times, float $max = 15) => TimedBenchmark::withTimes($times)
        ->snapshots(directory: $this->snapshots->path)->toAssert()->toBeRegressionTime(max: $max);
});

afterEach(function () {
    $this->snapshots->clean();
});

test('a regression throws without writing to either stream', function () {
    $directory = var_export($this->snapshots->path, true);

    expect(benchmarkOutput('$directory = ' . $directory . ';' . <<<'PHP'
        $check = fn ($ms) => TimedBenchmark::withTimes([[$ms]])->snapshots($directory)
            ->toAssert()->toBeRegressionTime(0);
        $check(1);
        try {
            $check(2);
            exit(1);
        } catch (AssertionError) {
        }
        PHP))->toBe(['', '']);
});

test('one baseline per key, unchanged after success or failure', function () {
    $check = $this->check;
    $check(['foo' => [100]]);
    $files = $this->snapshots->files();
    expect($files)->toHaveCount(1)->and(basename($files[0]))->toBe('foo.snap');
    $original = file_get_contents($files[0]);

    $check(['foo' => [90]]);
    $check(['foo' => [115], 'bar' => [1.0000123456789]]);
    expect($this->snapshots->files())->toHaveCount(2)
        ->and(fn () => $check(['foo' => [116]]))->toThrow(AssertionError::class, '16%')
        ->and(fn () => $check(['bar' => [1.000012345679]], 0))->toThrow(AssertionError::class)
        ->and(file_get_contents($files[0]))->toBe($original);
});

test('zero allowed growth accepts the same median from different samples', function () {
    $check = $this->check;
    $check([[0.15, 0.15]], 0);
    [$file]   = $this->snapshots->files();
    $original = file_get_contents($file);

    $check([[0.1, 0.2]], 0);

    expect(fn () => $check([[0.15 + 1e-10]], 0))->toThrow(AssertionError::class)
        ->and($this->snapshots->files())->toBe([$file])
        ->and(file_get_contents($file))->toBe($original);
});

test('a zero baseline allows only zero for any finite tolerance', function () {
    $check = $this->check;
    $check([[0]]);
    $check([[0]], 0);
    expect(fn () => $check([[0.000001]], PHP_FLOAT_MAX))->toThrow(AssertionError::class);
});

test('median and tail checks are independent', function () {
    $check = $this->check;
    $first = $check([[...array_fill(0, 99, 1), 500]], 0);
    expect($first->toBeP95Time(till: 50))->toBe($first);

    $next = $check([[...array_fill(0, 94, 1), ...array_fill(0, 6, 500)]], 0);
    expect(fn () => $next->toBeP95Time(till: 50))->toThrow(AssertionError::class, 'p95');
});

test('never treats a serialized average as a median', function () {
    $check = $this->check;
    $check([[100]]);
    [$file] = $this->snapshots->files();
    $legacy = file_get_contents(__DIR__ . '/../../Fixtures/snapshots/average-5.x.snap');
    file_put_contents($file, $legacy);

    expect(fn () => $check([[100]]))->toThrow(RuntimeException::class, 'snapshot')
        ->and(file_get_contents($file))->toBe($legacy)
        ->and($this->snapshots->files())->toBe([$file]);
});

test('decimal thresholds accept exact growth but reject a real excess', function (float $base, float $limit) {
    $check = $this->check;
    $check([[$base]]);
    $check([[$limit]]);

    expect(fn () => $check([[$limit + 1e-9]]))->toThrow(AssertionError::class)
        ->and(fn () => $check([[$base + 1e-15]], 0))->toThrow(AssertionError::class);
})->with([[0.03, 0.0345], [0.22, 0.253], [0.00022, 0.000253]]);
