<?php

declare(strict_types=1);

namespace DragonCode\Benchmark;

use Closure;
use DragonCode\Benchmark\Data\MetricData;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;

use function abs;
use function ceil;
use function count;
use function current;
use function hrtime;
use function is_array;
use function max;
use function sort;

class Benchmark
{
    private int $iterations = 100;

    private int $warmup = 0;

    private string $directory = './.benchmarks';

    private ?Closure $before = null;

    private ?Closure $beforeEach = null;

    private ?Closure $afterEach = null;

    private ?Closure $after = null;

    /** @var array<int|string, Closure> */
    private array $callbacks = [];

    public static function make(): static
    {
        return new static;
    }

    public function iterations(int $count): static
    {
        $this->iterations = max(1, abs($count));

        return $this;
    }

    public function warmup(int $count = 1): static
    {
        $this->warmup = max(1, abs($count));

        return $this;
    }

    public function snapshots(string $directory): static
    {
        $this->directory = $directory;

        return $this;
    }

    public function before(Closure $callback): static
    {
        $this->before = $callback;

        return $this;
    }

    public function beforeEach(Closure $callback): static
    {
        $this->beforeEach = $callback;

        return $this;
    }

    public function afterEach(Closure $callback): static
    {
        $this->afterEach = $callback;

        return $this;
    }

    public function after(Closure $callback): static
    {
        $this->after = $callback;

        return $this;
    }

    public function compare(array|Closure ...$callbacks): static
    {
        if (count($callbacks) === 1 && is_array(current($callbacks))) {
            $callbacks = current($callbacks);
        }

        $registered = $this->callbacks;
        foreach ($callbacks as $key => $callback) {
            if (! $callback instanceof Closure) {
                throw new ValueIsNotCallableException('Expected a Closure, got ' . get_debug_type($callback) . '.');
            }
            $registered[$key] = $callback;
        }
        $this->callbacks = $registered;

        return $this;
    }

    /** @return array<int|string, ResultData> */
    public function toData(): array
    {
        $results = [];
        $total   = $this->iterations + $this->warmup;
        foreach ($this->callbacks as $key => $callback) {
            $this->before?->__invoke($key);
            $samples = [];
            for ($i = 1; $i <= $total; $i++) {
                $prepared = $this->beforeEach?->__invoke($key, $i);
                $time     = $this->measure($callback, $i, $prepared);
                $this->afterEach?->__invoke($key, $i, $time);
                if ($i > $this->warmup) {
                    $samples[] = $time;
                }
            }
            $this->after?->__invoke($key);
            sort($samples);
            $n             = count($samples);
            $results[$key] = new ResultData(
                $n,
                new MetricData($samples[(int) ceil($n * .5) - 1]),
                new MetricData($samples[(int) ceil($n * .95) - 1]),
                new MetricData($samples[$n - 1]),
            );
        }

        return $results;
    }

    protected function measure(Closure $callback, int $iteration, mixed $prepared): float
    {
        $start = hrtime(true);
        $callback($iteration, $prepared);

        return (hrtime(true) - $start) / 1_000_000;
    }
}
