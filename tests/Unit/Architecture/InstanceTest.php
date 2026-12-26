<?php

declare(strict_types=1);

use DragonCode\Benchmark\Benchmark;

use function DragonCode\Benchmark\bench;

test('Composer loads the benchmark entry points', function () {
    expect(function_exists('DragonCode\Benchmark\bench'))->toBeTrue()
        ->and(class_exists(Benchmark::class))->toBeTrue();
});

test('each entry point creates an independent benchmark', function () {
    $instances = [bench(), new Benchmark, Benchmark::make()];
    foreach ($instances as $instance) {
        expect($instance)->toBeInstanceOf(Benchmark::class)->and($instance->toData())->toBe([]);
        $instance->compare(fn () => null);
    }

    expect(bench()->toData())->toBe([]);
});

test('settings preserve the instance and defer all calls', function () {
    $never = fn () => throw new LogicException('premature invocation');
    $b     = bench();

    expect($b->iterations(count: 2)->warmup(count: 0)->snapshots(directory: '.')
        ->before(callback: $never)->after(callback: $never)
        ->beforeEach(callback: $never)->afterEach(callback: $never)
        ->compare(callbacks: $never))->toBe($b);
});
