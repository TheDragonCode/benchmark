<?php

declare(strict_types=1);

const WARMUPS = 3;
const SERIES  = 15;

function check(bool $valid, string $reason): void
{
    if (! $valid) {
        throw new RuntimeException($reason);
    }
}

function verifyCalls(array $calls, int $cases, int $expected): void
{
    check($calls === array_fill(0, $cases, $expected), 'Unexpected callback count');
}

function verifyResults(array $results, array $expected): void
{
    check(array_keys($results) === array_keys($expected), 'Unexpected key order');

    foreach ($expected as $key => $values) {
        foreach ($values as $field => $value) {
            $result = $results[$key];
            $actual = $field === 'sampleCount' ? $result->sampleCount : $result->$field->time;
            check(abs($actual - $value) <= 1e-9, 'Incorrect timing statistic');
        }
    }
}

function fixtureResults(bool $legacy): array
{
    return $legacy ? [
        ['min' => 15.67890123, 'avg' => 53.02524845125, 'max' => 112.78901234, 'total' => 424.20198761],
        ['min' => 2.34567890, 'avg' => 5.94290024625, 'max' => 9.75678901, 'total' => 47.54320197],
    ] : [
        ['sampleCount' => 10, 'p50' => 19.28901234, 'p95' => 113.33901234, 'max' => 113.78901234],
        ['sampleCount' => 10, 'p50' => 5.90678901, 'p95' => 10.36178901, 'max' => 10.85678901],
    ];
}

function verifyTable(string $table, int $columns, bool $legacy): void
{
    $rows = [];
    foreach (explode(PHP_EOL, $table) as $line) {
        if (str_starts_with($line, '|')) {
            $cells        = array_map('trim', explode('|', trim($line, '|')));
            $label        = array_shift($cells);
            $rows[$label] = $cells;
        }
    }

    $expected = fixtureResults($legacy);
    check($rows['#'] === array_map('strval', range(0, $columns - 1)), 'Wrong columns');

    for ($i = 0; $i < $columns; $i++) {
        $rank = $i % 2 === 0 ? $columns / 2 + intdiv($i, 2) + 1 : intdiv($i, 2) + 1;
        check($rows['order'][$i] === (string) $rank, 'Wrong rank');

        foreach ($expected[$i % 2] as $field => $value) {
            if ($field === 'sampleCount') {
                check($rows['n'][$i] === (string) $value, 'Wrong sample size');

                continue;
            }

            $time = $legacy ? (string) $value : number_format($value, 3, '.', '');
            check(explode(' - ', $rows[$field][$i])[0] === $time . ' ms', 'Wrong time cell');
        }
    }
}

function summary(array $times): array
{
    check(count($times) === SERIES, 'Incomplete series');
    sort($times);

    return ['median_ns' => $times[7], 'iqr_ns' => ($times[10] + $times[11] - $times[3] - $times[4]) / 2];
}

function selfCheck(): void
{
    check(summary(range(15, 1)) == ['median_ns' => 8, 'iqr_ns' => 7], 'Invalid summary');
    check(is_callable('measure'), 'No measured series');

    $calls  = 0;
    $result = measure(2, static function () use (&$calls) {
        return ++$calls;
    }, static function (int $last) use (&$calls) {
        check($last === $calls, 'Wrong operation result');
    });

    verifyCalls([$calls], 1, (WARMUPS + SERIES) * 2);
    check($result['median_ns'] >= 0 && $result['iqr_ns'] >= 0, 'Invalid timing');
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    selfCheck();
}
