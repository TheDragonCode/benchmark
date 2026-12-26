<?php

declare(strict_types=1);

use DragonCode\Benchmark\Benchmark;
use DragonCode\Benchmark\Data\MetricData;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Services\AssertService;

use function DragonCode\Benchmark\bench;

test('public methods preserve named arguments, types and chain returns', function () {
    $signatures = static function (string $class): array {
        $methods = [];
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor()) {
                continue;
            }

            $parameters = [];
            foreach ($method->getParameters() as $parameter) {
                $parameters[] = $parameter->getType() . ' ' . ($parameter->isVariadic() ? '...' : '') . $parameter->name;
            }
            $methods[$method->name] = [implode(', ', $parameters), (string) $method->getReturnType()];
        }

        return $methods;
    };

    expect((string) (new ReflectionFunction(bench(...)))->getReturnType())->toBe(Benchmark::class)
        ->and($signatures(Benchmark::class))->toEqual([
            'make'       => ['', 'static'],
            'iterations' => ['int count', 'static'],
            'warmup'     => ['int count', 'static'],
            'snapshots'  => ['string directory', 'static'],
            'before'     => ['Closure callback', 'static'],
            'beforeEach' => ['Closure callback', 'static'],
            'afterEach'  => ['Closure callback', 'static'],
            'after'      => ['Closure callback', 'static'],
            'compare'    => ['Closure|array ...callbacks', 'static'],
            'toData'     => ['', 'array'],
            'toConsole'  => ['', 'void'],
            'toAssert'   => ['', AssertService::class],
        ])->and($signatures(AssertService::class))->toEqual([
            'toBeP50Time'        => ['?float from, ?float till', 'static'],
            'toBeP95Time'        => ['?float from, ?float till', 'static'],
            'toBeMaxTime'        => ['?float from, ?float till', 'static'],
            'toBeRegressionTime' => ['float max', 'static'],
        ]);
});

test('results expose only the immutable full sample statistics', function () {
    $row = bench()->iterations(1)->compare(fn () => null)->toData()[0];

    expect($row)->toBeInstanceOf(ResultData::class)
        ->and(array_keys(get_object_vars($row)))->toBe(['sampleCount', 'p50', 'p95', 'max'])
        ->and($row->p50)->toBeInstanceOf(MetricData::class)
        ->and(array_keys(get_object_vars($row->p50)))->toBe(['time'])
        ->and(fn () => $row->sampleCount = 0)->toThrow(Error::class)
        ->and(fn () => $row->max->time = 0.0)->toThrow(Error::class);
});
