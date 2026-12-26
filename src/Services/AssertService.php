<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Services;

use AssertionError;
use DragonCode\Benchmark\Data\ResultData;

final readonly class AssertService
{
    /** @param array<int|string, ResultData> $results */
    public function __construct(private array $results) {}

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
