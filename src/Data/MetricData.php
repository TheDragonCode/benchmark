<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Data;

final readonly class MetricData
{
    public function __construct(public float $time) {}
}
