<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('outer hooks run once in registration order for every registration form', function (bool $array, bool $named) {
    $events    = [];
    $callback  = static fn () => null;
    $callbacks = $named ? ['foo' => $callback, 'bar' => $callback] : [$callback, $callback];
    $b         = bench()->iterations(3)->before(function ($name) use (&$events) {
        $events[] = ['before', $name];
    })->after(function ($name) use (&$events) {
        $events[] = ['after', $name];
    });

    $array ? $b->compare($callbacks) : $b->compare(...$callbacks);
    $b->toData();
    [$first, $second] = array_keys($callbacks);

    expect($events)->toBe([['before', $first], ['before', $second], ['after', $first], ['after', $second]]);
})->with([true, false])->with([true, false]);
