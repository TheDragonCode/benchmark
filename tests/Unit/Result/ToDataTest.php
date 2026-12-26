<?php

declare(strict_types=1);

use DragonCode\Benchmark\Data\MetricData;
use DragonCode\Benchmark\Data\ResultData;

use function DragonCode\Benchmark\bench;

test('one measurement produces identical times in milliseconds', function () {
    $time   = null;
    $result = bench()->iterations(count: 1)
        ->afterEach(function ($key, $i, $elapsed) use (&$time) {
            $time = $elapsed;
        })
        ->compare(foo: static fn () => 123)->toData()['foo'];

    expect($result)->toBeInstanceOf(ResultData::class)
        ->and($result->sampleCount)->toBe(1)
        ->and($time)->toBeFloat()->toBeGreaterThanOrEqual(0.0);

    foreach ([$result->p50, $result->p95, $result->max] as $metric) {
        expect($metric)->toBeInstanceOf(MetricData::class)->and($metric->time)->toBe($time);
    }
});

test('each real comparison returns its own result', function () {
    $data = bench()->compare(static fn () => true, foo: static fn () => false)->toData();
    expect(array_keys($data))->toBe([0, 'foo']);

    foreach ($data as $row) {
        expect($row->sampleCount)->toBe(100)
            ->and($row->p50->time)->toBeFloat()
            ->and($row->p95->time)->toBeFloat()
            ->and($row->max->time)->toBeFloat();
    }
});
