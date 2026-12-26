<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Data;

final readonly class ResultData
{
    public function __construct(
        public int $sampleCount,
        public MetricData $p50,
        public MetricData $p95,
        public MetricData $max,
    ) {}
}
