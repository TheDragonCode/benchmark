<?php

declare(strict_types=1);

use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;

use function DragonCode\Benchmark\bench;

test('the variadic type rejects unsupported inputs', function () {
    expect(fn () => bench()->compare(123))->toThrow(TypeError::class);
});

test('an invalid group leaves every earlier registration intact', function (mixed $bad) {
    $never = fn () => throw new LogicException('invalid group leaked');
    $b     = bench()->iterations(1)->compare(foo: static fn () => null);

    expect(fn () => $b->compare(['foo' => $never, 7 => $never, 'invalid' => $bad]))
        ->toThrow(ValueIsNotCallableException::class)
        ->and(is_subclass_of(ValueIsNotCallableException::class, TypeError::class))->toBeTrue()
        ->and(array_keys($b->toData()))->toBe(['foo']);
})->with([123, 'strlen', null, [[]]]);
