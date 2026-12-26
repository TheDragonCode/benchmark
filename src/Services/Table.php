<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Services;

use const PHP_EOL;
use const SORT_NUMERIC;

use DragonCode\Benchmark\Data\ResultData;

use function array_flip;
use function array_keys;
use function array_map;
use function asort;
use function implode;
use function max;
use function mb_str_pad;
use function mb_strlen;
use function number_format;
use function str_repeat;

/** @internal */
final class Table
{
    /** @param array<int|string, ResultData> $results */
    public static function render(array $results): string
    {
        $medians = array_map(static fn (ResultData $result) => $result->p50->time, $results);
        asort($medians, SORT_NUMERIC);
        $ranks = array_flip(array_keys($medians));

        $lines  = ['| #     |', '| n     |', '| p50   |', '| p95   |', '| max   |', '| order |'];
        $border = '+-------+';
        foreach ($results as $name => $result) {
            $cells = [
                (string) $name,
                (string) $result->sampleCount,
                self::duration($result->p50->time),
                self::duration($result->p95->time),
                self::duration($result->max->time),
                (string) ($ranks[$name] + 1),
            ];
            $width = max(array_map(mb_strlen(...), $cells));
            $border .= str_repeat('-', $width + 2) . '+';
            foreach ($cells as $i => $cell) {
                $lines[$i] .= ' ' . mb_str_pad($cell, $width) . ' |';
            }
        }

        return implode(PHP_EOL, [$border, $lines[0], $border, $lines[1], $lines[2], $lines[3], $lines[4], $border, $lines[5], $border]) . PHP_EOL;
    }

    private static function duration(float $ms): string
    {
        return match (true) {
            $ms < 0.001 => self::format($ms * 1_000_000, 'ns', 'µs'),
            $ms < 1     => self::format($ms * 1000, 'µs', 'ms'),
            $ms < 1000  => self::format($ms, 'ms', 's'),
            default     => number_format($ms / 1000, 3, '.', '') . ' s',
        };
    }

    private static function format(float $value, string $unit, string $next): string
    {
        $rounded = number_format($value, 3, '.', '');

        return $rounded === '1000.000' ? '1.000 ' . $next : $rounded . ' ' . $unit;
    }
}
