<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('positional, named and mixed registrations', function () {
    $call = static fn () => true;
    $b    = bench()->iterations(1);

    expect(array_keys($b->compare($call, $call)->toData()))->toBe([0, 1])
        ->and(array_keys(bench()->iterations(1)->compare(foo: $call, bar: $call)->toData()))->toBe(['foo', 'bar'])
        ->and(array_keys(bench()->iterations(1)->compare($call, foo: $call, bar: $call)->toData()))->toBe([0, 'foo', 'bar']);
});
