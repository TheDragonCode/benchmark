<?php

declare(strict_types=1);

namespace DragonCode\Benchmark;

use const PHP_EOL;
use const STDERR;

use Closure;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;
use DragonCode\Benchmark\Services\AssertService;
use DragonCode\Benchmark\Services\Table;
use ReflectionFunction;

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

    private ?AssertService $assertions = null;

    private bool $changed = true;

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
        $this->directory  = $directory;
        $this->assertions = null;

        return $this;
    }

    public function before(Closure $callback): static
    {
        $this->before = self::adapt($callback, 1);

        return $this->invalidate();
    }

    public function beforeEach(Closure $callback): static
    {
        $this->beforeEach = self::adapt($callback, 2);

        return $this->invalidate();
    }

    public function afterEach(Closure $callback): static
    {
        $this->afterEach = self::adapt($callback, 3);

        return $this->invalidate();
    }

    public function after(Closure $callback): static
    {
        $this->after = self::adapt($callback, 1);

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
        if ($this->results !== null) {
            return $this->results;
        }

        $this->changed = false;
        $results       = $this->run();
        if (! $this->changed) {
            $this->results = $results;
        }

        return $results;
    }

    public function toAssert(): AssertService
    {
        if ($this->assertions !== null) {
            return $this->assertions;
        }

        $assertions = new AssertService($this->toData(), $this->directory);
        if (! $this->changed) {
            $this->assertions = $assertions;
        }

        return $assertions;
    }

    public function toConsole(): void
    {
        $table = $this->table;
        if ($table === null) {
            $results = $this->toData();
            $table   = $results === [] ? '[INFO] No comparisons were made.' . PHP_EOL : Table::render($results);
            if (! $this->changed) {
                $this->table = $table;
            }
        }

        fwrite(STDERR, $table);
    }

    private function invalidate(): static
    {
        if (! $this->changed) {
            $this->changed    = true;
            $this->assertions = null;
            $this->results    = null;
            $this->table      = null;
        }

        return $this;
    }

    private function run(): array
    {
        if ($this->callbacks === []) {
            return [];
        }

        // Hooks can reconfigure the next run. Keep this run on its initial settings.
        $phases     = [$this->warmup, $this->iterations];
        $before     = $this->before;
        $after      = $this->after;
        $beforeEach = $this->beforeEach;
        $afterEach  = $this->afterEach;
        $callbacks  = array_map(self::adapt(...), $this->callbacks);
        $keys       = array_keys($callbacks);
        $count      = count($keys);
        $samples    = array_fill_keys($keys, []);
        foreach ($keys as $key) {
            $before?->__invoke($key);
        }

        $iteration = 0;
        foreach ($phases as $phase => $rounds) {
            for ($round = 0; $round < $rounds; $round++) {
                $iteration++;
                for ($offset = 0; $offset < $count; $offset++) {
                    $key      = $keys[($round + $offset) % $count];
                    $prepared = $beforeEach?->__invoke($key, $iteration);
                    $time     = $this->measure($callbacks[$key], $iteration, $prepared);
                    $afterEach?->__invoke($key, $iteration, $time);
                    if ($phase === 1) {
                        $samples[$key][] = $time;
                    }
                }
            }
        }

        foreach ($keys as $key) {
            $after?->__invoke($key);
        }

        return array_map(static fn (array $times) => new ResultData($times), $samples);
    }

    private static function adapt(Closure $callback, int $arguments = 2): Closure
    {
        // Only internal functions reject extra positional arguments.
        $function = new ReflectionFunction($callback);
        if (! $function->isInternal() || $function->isVariadic()) {
            return $callback;
        }

        $count = $function->getNumberOfParameters();
        if ($count >= $arguments) {
            return $callback;
        }

        return match ($count) {
            0 => static fn () => $callback(),
            1 => static fn ($first) => $callback($first),
            2 => static fn ($first, $second) => $callback($first, $second),
        };
    }

    protected function measure(Closure $callback, int $iteration, mixed $prepared): float
    {
        $start = hrtime(true);
        $callback($iteration, $prepared);

        return (hrtime(true) - $start) / 1_000_000;
    }
}
