<?php

declare(strict_types=1);

use Tests\Fixtures\snapshots\Snapshots;
use Tests\Fixtures\TimedBenchmark;

beforeEach(function () {
    $this->snapshots = new Snapshots;
    $this->dir       = $this->snapshots->path;
    $this->save      = fn ($directory, $times) => TimedBenchmark::withTimes($times)
        ->snapshots($directory)->toAssert()->toBeRegressionTime(0);
});

afterEach(function () {
    $this->snapshots->clean();
});

test('one assertion object isolates two call sites with the same keys', function () {
    $assert = TimedBenchmark::withTimes(['foo' => [1]])->snapshots($this->dir)->toAssert();
    for ($i = 0; $i < 2; $i++) {
        $assert->toBeRegressionTime(0);
        $assert->toBeRegressionTime(0);
    }

    $files = $this->snapshots->files();
    expect($files)->toHaveCount(2)->and(dirname($files[0]))->not->toBe(dirname($files[1]));
});

test('a directory change reuses data and changes only the destination', function () {
    $count = 0;
    $b     = TimedBenchmark::withTimes(['foo' => [19.28901234]])->before(function () use (&$count) {
        $count++;
    });
    foreach (['a', 'b', 'a'] as $directory) {
        $b->snapshots($this->dir . '/' . $directory)->toAssert()->toBeRegressionTime(0);
    }
    $files = $this->snapshots->files();

    expect($count)->toBe(1)->and($files)->toHaveCount(2)
        ->and(file_get_contents($files[0]))->toBe(file_get_contents($files[1]));
});

test('comparison names identify distinct files inside the call site', function () {
    $names = ['foo', '../foo', '..\foo', 'x/y', 'x:y', '', 'A', 'a', 'nul', str_repeat('x', 300)];
    $times = array_fill_keys($names, [1]);
    ($this->save)($this->dir, $times);
    ($this->save)($this->dir, $times);
    $files = $this->snapshots->files();

    expect($files)->toHaveCount(count($names))
        ->and(array_unique(array_map(dirname(...), $files)))->toHaveCount(1)
        ->and(array_map(basename(...), $files))->toContain('foo.snap');
});

test('incompatible and damaged snapshots remain byte-for-byte unchanged', function (string $contents) {
    $save = $this->save;
    $save($this->dir, [[1]]);
    [$file] = $this->snapshots->files();
    file_put_contents($file, $contents);

    expect(fn () => $save($this->dir, [[1]]))->toThrow(RuntimeException::class, 'snapshot')
        ->and($this->snapshots->files())->toBe([$file])
        ->and(file_get_contents($file))->toBe($contents);
})->with(function () {
    $valid = file_get_contents(__DIR__ . '/../../Fixtures/snapshots/Collector-0.snap');

    return [
        '', '{', '[]', 'null',
        str_replace('p50', 'avg', $valid),
        str_replace('ms', 'ns', $valid),
        str_replace('type7', 'nearest', $valid),
        str_replace('"version":1', '"version":0', $valid),
        str_replace('19.28901234', '-1', $valid),
        str_replace('19.28901234', '"1"', $valid),
        str_replace('19.28901234', '1e500', $valid),
    ];
});

test('an unreadable baseline is not a missing file', function () {
    $save = $this->save;
    $save($this->dir, [[1]]);
    [$file] = $this->snapshots->files();
    unlink($file);
    mkdir($file);

    expect(fn () => $save($this->dir, [[1]]))->toThrow(RuntimeException::class, 'read snapshot')
        ->and(is_dir($file))->toBeTrue();
});

test('a file blocking directory creation is preserved', function () {
    $blocker = $this->dir . '/blocked';
    file_put_contents($blocker, 'unchanged');

    expect(fn () => ($this->save)($blocker, [[1]]))->toThrow(RuntimeException::class, 'snapshot')
        ->and(file_get_contents($blocker))->toBe('unchanged');
});
