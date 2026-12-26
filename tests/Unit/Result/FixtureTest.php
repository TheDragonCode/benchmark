<?php

declare(strict_types=1);

use Tests\Fixtures\TimedBenchmark;

test('fixture timings stay with their registered keys', function (string $fixture, array $expected) {
    $samples   = require __DIR__ . '/../../Fixtures/' . $fixture . 'Fixture.php';
    $benchmark = TimedBenchmark::withTimes($samples);
    $rows      = $benchmark->toData();

    expect(array_keys($rows))->toBe([0, 1]);
    foreach ($expected as $key => [$p50, $p95, $max]) {
        expect($rows[$key]->sampleCount)->toBe(count($samples[$key]))
            ->and($rows[$key]->p50->time)->toEqualWithDelta($p50, 1e-9)
            ->and($rows[$key]->p95->time)->toEqualWithDelta($p95, 1e-9)
            ->and($rows[$key]->max->time)->toBe($max);
    }
})->with([
    ['Collector', [[19.28901234, 113.33901234, 113.78901234], [5.90678901, 10.36178901, 10.85678901]]],
    ['DeviationCollector', [[20.28901234, 115.83901234, 116.78901234], [6.90678901, 12.76178901, 14.75678901]]],
]);

test('data, assertions, baselines and console share the fixture run', function (string $fixture) {
    [$out, $err] = benchmarkOutput('$fixture = ' . var_export($fixture, true) . ';' . <<<'PHP'
        $directory = new Tests\Fixtures\snapshots\Snapshots;
        try {
            $samples = require "tests/Fixtures/{$fixture}Fixture.php";
            $calls = 0;
            $b = TimedBenchmark::withTimes($samples)->snapshots($directory->path)
                ->afterEach(function () use (&$calls) { $calls++; });
            $rows = $b->toData();
            $assert = $b->toAssert()->toBeP50Time(5, 21)->toBeP95Time(10, 116)->toBeMaxTime(10, 117);
            for ($i = 0; $i < 2; $i++) {
                if ($assert->toBeRegressionTime(0) !== $assert) exit(1);
            }
            $b->toConsole();
            $files = $directory->files();
            if (count($files) !== 2 || $calls !== 2 * count($samples[0])) exit(2);
            foreach ($files as $key => $file) {
                $expected = json_decode(file_get_contents("tests/Fixtures/snapshots/$fixture-$key.snap"), true);
                if (json_decode(file_get_contents($file), true) !== $expected || $rows[$key]->p50->time !== $expected['time']) exit(3);
            }
        } finally {
            $directory->clean();
        }
        PHP);

    expect($out)->toBe('')->and($err)->toBe(expectedTable(strtolower($fixture)));
})->with(['Collector', 'DeviationCollector']);
