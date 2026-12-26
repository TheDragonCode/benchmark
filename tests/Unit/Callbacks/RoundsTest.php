<?php

declare(strict_types=1);

use Tests\Fixtures\TimedBenchmark;

use function DragonCode\Benchmark\bench;

test('all outer hooks surround both phases, rotation restarts and iteration numbers continue', function () {
    $events    = [];
    $callbacks = [];
    foreach (['A' => 10, 'B' => 20, 'C' => 30] as $name => $offset) {
        $callbacks[$name] = function ($i, $value) use (&$events, $name, $offset) {
            $events[] = "call $name $i $value";

            return $offset + $i;
        };
    }

    $rows = TimedBenchmark::make()->iterations(3)->warmup(2)
        ->before(function ($name) use (&$events) {
            $events[] = "open $name";
        })->beforeEach(function ($name, $i) use (&$events) {
            $events[] = "prepare $name $i";

            return $name . $i;
        })->afterEach(function ($name, $i, $time) use (&$events) {
            $events[] = "record $name $i $time";
        })->after(function ($name) use (&$events) {
            $events[] = "close $name";
        })->compare($callbacks)->toData();

    $expected = ['open A', 'open B', 'open C'];
    foreach ([1 => 'ABC', 'BCA', 'ABC', 'BCA', 'CAB'] as $i => $order) {
        foreach (str_split($order) as $name) {
            $time       = ['A' => 10, 'B' => 20, 'C' => 30][$name] + $i;
            $expected[] = "prepare $name $i";
            $expected[] = "call $name $i $name$i";
            $expected[] = "record $name $i $time";
        }
    }

    expect($events)->toBe([...$expected, 'close A', 'close B', 'close C'])
        ->and(array_keys($rows))->toBe(['A', 'B', 'C']);

    foreach (['A' => 14.0, 'B' => 24.0, 'C' => 34.0] as $name => $median) {
        expect($rows[$name]->sampleCount)->toBe(3)->and($rows[$name]->p50->time)->toBe($median);
    }
});

test('each round visits every case once without padding', function (int $count, int $rounds, array $starts) {
    $order     = [];
    $callbacks = [];
    foreach (array_slice([42, 'B', -3], 0, $count) as $key) {
        $callbacks[$key] = static function ($i) use ($key, &$order) {
            $order[$i][] = $key;
        };
    }

    $data = bench()->iterations($rounds)->compare($callbacks)->toData();
    $keys = array_keys($callbacks);
    expect(array_keys($data))->toBe($keys)
        ->and($order)->toHaveCount($rounds)
        ->and(array_count_values(array_column($order, 0)))->toBe($starts);

    foreach ($order as $row) {
        expect($row)->toBe($keys);
        $keys[] = array_shift($keys);
    }
})->with([
    [1, 3, [42 => 3]],
    [2, 3, [42 => 2, 'B' => 1]],
    [3, 100, [42 => 34, 'B' => 33, -3 => 33]],
]);
