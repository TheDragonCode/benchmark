<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Closure;
use DragonCode\Benchmark\Benchmark;

final class TimedBenchmark extends Benchmark
{
    /** @param array<int|string, list<float|int>> $samples */
    public static function withTimes(array $samples): static
    {
        $callbacks = [];
        foreach ($samples as $key => $times) {
            $callbacks[$key] = static fn (int $i) => $times[$i - 1];
        }

        return self::make()->iterations(count(reset($samples)))->compare($callbacks);
    }

    protected function measure(Closure $callback, int $iteration, mixed $prepared): float
    {
        return $callback($iteration, $prepared);
    }
}
