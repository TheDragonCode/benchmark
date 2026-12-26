<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('afterEach receives each raw duration with the original numeric key', function () {
    $times = [];
    $data  = bench()->iterations(3)->afterEach(function ($key, $iteration, $time) use (&$times) {
        $times[$key][$iteration] = $time;
    })->compare([17 => static fn () => null])->toData();

    expect(array_keys($times))->toBe([17])
        ->and(array_keys($times[17]))->toBe([1, 2, 3])
        ->and($data[17]->max->time)->toBe(max($times[17]));
});
