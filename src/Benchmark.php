<?php

declare(strict_types=1);

namespace DragonCode\Benchmark;

use const PHP_EOL;
use const STDERR;

use Closure;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\NoComparisonsException;
use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;
use DragonCode\Benchmark\Services\AssertService;
use DragonCode\Benchmark\Services\Table;

use function abs;
use function array_fill_keys;
use function array_keys;
use function array_map;
use function count;
use function current;
use function fwrite;
use function hrtime;
use function is_array;
use function max;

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

    /** @var array<int|string, ResultData>|null */
    private ?array $results = null;

    private ?string $table = null;

    public static function make(): static
    {
        return new static;
    }

    public function iterations(int $count): static
    {
        $this->iterations = max(1, abs($count));

        return $this->invalidate();
    }

    public function warmup(int $count = 1): static
    {
        $this->warmup = max(1, abs($count));

        return $this->invalidate();
    }

    public function snapshots(string $directory): static
    {
        $this->directory = $directory;

        return $this;
    }

    public function before(Closure $callback): static
    {
        $this->before = $callback;

        return $this->invalidate();
    }

    public function beforeEach(Closure $callback): static
    {
        $this->beforeEach = $callback;

        return $this->invalidate();
    }

    public function afterEach(Closure $callback): static
    {
        $this->afterEach = $callback;

        return $this->invalidate();
    }

    public function after(Closure $callback): static
    {
        $this->after = $callback;

        return $this->invalidate();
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

        return $this->invalidate();
    }

    /** @return array<int|string, ResultData> */
    public function toData(): array
    {
        return $this->results ??= $this->run();
    }

    public function toAssert(): AssertService
    {
        $results = $this->toData();
        if ($results === []) {
            throw new NoComparisonsException('No comparisons were made.');
        }

        return new AssertService($results, $this->directory);
    }

    public function toConsole(): void
    {
        if ($this->table === null) {
            $results     = $this->toData();
            $this->table = $results === [] ? '[INFO] No comparisons were made.' . PHP_EOL : Table::render($results);
        }

        fwrite(STDERR, $this->table);
    }

    private function invalidate(): static
    {
        $this->results = null;
        $this->table   = null;

        return $this;
    }

    private function run(): array
    {
        if ($this->callbacks === []) {
            return [];
        }

        $keys    = array_keys($this->callbacks);
        $count   = count($keys);
        $samples = array_fill_keys($keys, []);
        foreach ($keys as $key) {
            $this->before?->__invoke($key);
        }

        $iteration = 0;
        foreach ([$this->warmup, $this->iterations] as $phase => $rounds) {
            for ($round = 0; $round < $rounds; $round++) {
                $iteration++;
                for ($offset = 0; $offset < $count; $offset++) {
                    $key      = $keys[($round + $offset) % $count];
                    $prepared = $this->beforeEach?->__invoke($key, $iteration);
                    $time     = $this->measure($this->callbacks[$key], $iteration, $prepared);
                    $this->afterEach?->__invoke($key, $iteration, $time);
                    if ($phase === 1) {
                        $samples[$key][] = $time;
                    }
                }
            }
        }

        foreach ($keys as $key) {
            $this->after?->__invoke($key);
        }

        return array_map(static fn (array $times) => new ResultData($times), $samples);
    }

    protected function measure(Closure $callback, int $iteration, mixed $prepared): float
    {
        $start = hrtime(true);
        $callback($iteration, $prepared);

        return (hrtime(true) - $start) / 1_000_000;
    }
}
