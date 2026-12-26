<?php

declare(strict_types=1);

use function DragonCode\Benchmark\bench;

test('empty data calls no hooks and permits later registration', function () {
    $never = fn () => throw new LogicException('unexpected hook');
    $b     = bench()->before($never)->after($never)->beforeEach($never)->afterEach($never);

    expect($b->toData())->toBe([])
        ->and($b->compare([])->toData())->toBe([])
        ->and($b->compare(fn () => null))->toBe($b);
});
