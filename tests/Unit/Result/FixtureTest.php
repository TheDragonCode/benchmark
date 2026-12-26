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
