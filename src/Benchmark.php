<?php

declare(strict_types=1);

namespace DragonCode\Benchmark;

use Closure;
use DragonCode\Benchmark\Data\MetricData;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;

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
        if (count($callbacks) === 1 && is_array(reset($callbacks))) {
            $callbacks = reset($callbacks);
        }

        $validated = [];
        foreach ($callbacks as $key => $callback) {
            if (! $callback instanceof Closure) {
                throw new ValueIsNotCallableException('Expected a Closure, got ' . get_debug_type($callback) . '.');
            }
            $validated[$key] = $callback;
        }
        $this->callbacks = array_replace($this->callbacks, $validated);

        return $this;
    }

    /** @return array<int|string, ResultData> */
    public function toData(): array
    {
        $results = [];
        foreach ($this->callbacks as $key => $callback) {
            $start = hrtime(true);
            $callback(1, null);
            $time          = new MetricData((hrtime(true) - $start) / 1_000_000);
            $results[$key] = new ResultData(1, $time, $time, $time);
        }

        return $results;
    }
}
