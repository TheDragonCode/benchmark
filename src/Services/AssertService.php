<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Services;

use const DEBUG_BACKTRACE_IGNORE_ARGS;
use const INF;
use const PHP_FLOAT_EPSILON;

use AssertionError;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\NoComparisonsException;

use function debug_backtrace;
use function max;

final readonly class AssertService
{
    /** @param array<int|string, ResultData> $results */
    public function __construct(private array $results, private string $directory)
    {
        if ($results === []) {
            throw new NoComparisonsException('No comparisons were made.');
        }
    }

    public function toBeP50Time(?float $from = null, ?float $till = null): static
    {
        return $this->between('p50', $from, $till);
    }

    public function toBeP95Time(?float $from = null, ?float $till = null): static
    {
        return $this->between('p95', $from, $till);
    }

    public function toBeMaxTime(?float $from = null, ?float $till = null): static
    {
        return $this->between('max', $from, $till);
    }

    public function toBeRegressionTime(float $max): static
    {
        $caller    = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];
        $snapshots = new Snapshots($this->directory, $caller['file'], $caller['line']);
        foreach ($this->results as $name => $result) {
            $time = $result->p50->time;
            $base = $snapshots->baseline($name, $time);
            if ($base === null) {
                continue;
            }

            // Compare in milliseconds to keep exact decimal boundaries inclusive.
            $limit = $base + $base * ($max / 100);

            $epsilon = $max > 0 && $base > 0 ? PHP_FLOAT_EPSILON * max($time, $limit) : 0;
            if ($time - $limit > $epsilon) {
                $change = $base > 0 ? 100 * ($time - $base) / $base : INF;
                throw new AssertionError("$name p50 was $time ms against $base ms, regression $change% exceeds $max%.");
            }
        }

        return $this;
    }

    private function between(string $metric, ?float $from, ?float $till): static
    {
        $from ??= 0.0;
        foreach ($this->results as $name => $result) {
            $time = $result->$metric->time;
            if ($time < $from) {
                throw new AssertionError("$name $metric was $time ms, below the minimum of $from ms.");
            }
            if ($till !== null && $time > $till) {
                throw new AssertionError("$name $metric was $time ms, above the maximum of $till ms.");
            }
        }

        return $this;
    }
}
