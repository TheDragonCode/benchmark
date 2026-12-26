<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('array registration preserves keys and replaces in place', function () {
    $calls  = [];
    $old    = fn () => throw new LogicException('replaced');
    $record = static function (string $id) use (&$calls) {
        return static function () use (&$calls, $id) {
            $calls[] = $id;
        };
    };
    $b = bench()->iterations(1)->compare([7 => $record('a'), 'foo' => $old, -2 => $record('b')])
        ->compare(['foo' => $record('new'), 'bar' => $record('c')]);

    expect($calls)->toBe([])
        ->and(array_keys($b->toData()))->toBe([7, 'foo', -2, 'bar'])
        ->and($calls)->toBe(['a', 'new', 'b', 'c']);
});

test('registration retains the validated closure if an array reference changes', function () {
    $callback = static fn () => true;
    $b        = bench()->iterations(1)->compare(['foo' => &$callback]);
    $callback = null;

    expect(array_keys($b->toData()))->toBe(['foo']);
});
