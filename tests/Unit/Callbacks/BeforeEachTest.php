<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('beforeEach passes its result unchanged as the second argument', function () {
    $marker = new stdClass;
    $events = [];
    bench()->iterations(2)->warmup()
        ->before(function (...$args) use (&$events) {
            $events[] = ['before', $args];
        })
        ->beforeEach(function (...$args) use (&$events, $marker) {
            $events[] = ['prepare', $args];

            return $marker;
        })
        ->afterEach(function (...$args) use (&$events) {
            expect($args)->toHaveCount(3)->and(array_pop($args))->toBeFloat();
            $events[] = ['measured', $args];
        })
        ->after(function (...$args) use (&$events) {
            $events[] = ['after', $args];
        })
        ->compare(foo: function (...$args) use (&$events) {
            $events[] = ['call', $args];
        })->toData();

    $expected = [['before', ['foo']]];
    foreach ([1, 2, 3] as $i) {
        $expected[] = ['prepare', ['foo', $i]];
        $expected[] = ['call', [$i, $marker]];
        $expected[] = ['measured', ['foo', $i]];
    }
    $expected[] = ['after', ['foo']];

    expect($events)->toBe($expected);
});

test('without preparation callbacks receive null', function () {
    $args = [];
    bench()->iterations(1)->compare(function (...$values) use (&$args) {
        $args = $values;
    })->toData();

    expect($args)->toBe([1, null]);
});

test('internal closures may take fewer arguments, just like user closures', function () {
    $rows = bench()->iterations(2)
        ->before(time(...))->after(time(...))
        ->beforeEach(strtoupper(...))->afterEach(get_debug_type(...))
        ->compare(first: time(...), second: abs(...))->toData();

    expect($rows['first']->sampleCount)->toBe(2)->and($rows['second']->sampleCount)->toBe(2);
});
