<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Data;

use const SORT_NUMERIC;

use InvalidArgumentException;

use function count;
use function intdiv;
use function sort;

final readonly class ResultData
{
    public int $sampleCount;

    public MetricData $p50;

    public MetricData $p95;

    public MetricData $max;

    /** @param non-empty-list<float> $samples */
    public function __construct(array $samples)
    {
        if ($samples === []) {
            throw new InvalidArgumentException('At least one measurement is required.');
        }

        sort($samples, SORT_NUMERIC);
        $this->sampleCount = count($samples);
        $last              = $this->sampleCount - 1;

        // Type 7 positions in hundredths keep exact sample boundaries integral.
        $this->p50 = self::percentile($samples, $last * 50);
        $this->p95 = self::percentile($samples, $last * 95);
        $this->max = new MetricData($samples[$last]);
    }

    private static function percentile(array $samples, int $position): MetricData
    {
        $index    = intdiv($position, 100);
        $fraction = ($position % 100) / 100;
        $value    = $samples[$index];

        if ($fraction > 0) {
            $value += $fraction * ($samples[$index + 1] - $value);
        }

        return new MetricData($value);
    }
}
