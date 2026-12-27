<?php

declare(strict_types=1);

use DragonCode\Benchmark\Benchmark;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Services\AssertService;
use DragonCode\Benchmark\Services\ResultService;
use DragonCode\Benchmark\Services\Table;
use DragonCode\Benchmark\Transformers\ResultTransformer;
use DragonCode\Benchmark\View\TableView;
use DragonCode\Benchmark\View\View;
use Tests\Fixtures\TimedBenchmark;

use function DragonCode\Benchmark\bench;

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
            $cells = array_map('trim', explode('|', trim($line, '|')));
            $label = array_shift($cells);
            check(! isset($rows[$label]) && count($cells) === $columns, 'Unexpected row');
            $rows[$label] = $cells;
        }
    }

    $labels = $legacy ? ['#', 'min', 'max', 'avg', 'total', 'order'] : ['#', 'n', 'p50', 'p95', 'max', 'order'];
    check(array_keys($rows) === $labels, 'Wrong table rows');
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

            $cell = $legacy ? $value . ' ms - 0 bytes' : number_format($value, 3, '.', '') . ' ms';
            check($rows[$field][$i] === $cell, 'Wrong time cell');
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

function measure(int $batch, Closure $run, Closure $verify): array
{
    $times = [];
    for ($series = -WARMUPS; $series < SERIES; $series++) {
        $start = hrtime(true);
        for ($i = 0; $i < $batch; $i++) {
            $value = $run();
        }
        $elapsed = hrtime(true) - $start;

        $verify($value);
        unset($value);
        if ($series >= 0) {
            $times[] = $elapsed / $batch;
        }
    }

    return ['batch' => $batch] + summary($times);
}

function preparation(int $count, bool $named): array
{
    $callbacks = [];
    $calls     = array_fill(0, $count, 0);
    foreach ($calls as $key => $_) {
        $callbacks['case' . $key] = static function () use (&$calls, $key) {
            $calls[$key]++;
        };
    }

    $run = $named ? static fn () => bench()->compare(...$callbacks) : static fn () => bench()->compare($callbacks);

    return measure(1000, $run, static function (Benchmark $value) use (&$calls, $count) {
        verifyCalls($calls, $count, 0);
    });
}

function samples(int $cases, int $size): array
{
    if ($size === 10 || $size === 20) {
        return require __DIR__ . '/../Fixtures/' . ($size === 10 ? 'Collector' : 'DeviationCollector') . 'Fixture.php';
    }

    $samples = [];
    for ($key = 0; $key < $cases; $key++) {
        for ($i = 0; $i < $size; $i++) {
            $samples[$key][] = (($i * 7919 + $key * 13) % 10007) / 100;
        }
    }

    return $samples;
}

function reference(array $values, bool $legacy): array
{
    sort($values, SORT_NUMERIC);
    $n = count($values);
    if ($legacy) {
        $trim   = intdiv($n, 10);
        $values = array_slice($values, $trim, $n - 2 * $trim);
        $sum    = array_sum($values);

        return ['min' => min($values), 'avg' => $sum / count($values), 'max' => max($values), 'total' => $sum];
    }

    $percentile = static function (float $p) use ($values, $n): float {
        $at   = ($n - 1) * $p;
        $low  = (int) floor($at);
        $high = (int) ceil($at);

        return $values[$low] + ($at - $low) * ($values[$high] - $values[$low]);
    };

    return ['sampleCount' => $n, 'p50' => $percentile(.5), 'p95' => $percentile(.95), 'max' => max($values)];
}

function calculation(array $samples): Closure
{
    if (! class_exists(ResultService::class)) {
        return static fn () => array_map(static fn ($values) => new ResultData($values), $samples);
    }

    $calculator = new ResultService;
    $pairs      = array_map(static fn ($values) => array_map(static fn ($ms) => [$ms, 0], $values), $samples);

    return static fn () => $calculator->map($pairs);
}

function calculate(array $samples, bool $legacy, int $batch = 100): array
{
    $run      = calculation($samples);
    $expected = array_map(static fn ($values) => reference($values, $legacy), $samples);

    return measure($batch, $run, static fn ($result) => verifyResults($result, $expected));
}

function legacyTable(array $rows): array
{
    $transformer = new ResultTransformer;
    $view        = new TableView;
    $property    = new ReflectionProperty(View::class, 'stream');
    $property->setValue(null, $stream = fopen('php://memory', 'w+b'));
    $render = static fn () => $view->show($transformer->toTable($rows));
    $render();
    rewind($stream);
    $table = stream_get_contents($stream);
    rewind($stream);
    $format = measure(30, $render, static function () use ($stream, $table) {
        rewind($stream);
        check(stream_get_contents($stream) === str_repeat($table, 30), 'Changed formatting');
        rewind($stream);
    });
    $property->setValue(null, null);
    fclose($stream);

    return [$format, $table];
}

function presentation(int $count, bool $legacy): array
{
    $fixture = samples(2, 10);
    $samples = array_map(static fn ($i) => $fixture[$i % 2], range(0, $count - 1));
    $calls   = 0;
    if ($legacy) {
        $rows    = calculation($samples)();
        $service = new ResultService;
        $service->force($rows);
        $benchmark        = new Benchmark(result: $service);
        [$format, $table] = legacyTable($rows);
    } else {
        require_once __DIR__ . '/../Fixtures/TimedBenchmark.php';
        $benchmark = TimedBenchmark::withTimes($samples)->afterEach(static function () use (&$calls) {
            $calls++;
        });
        $rows   = $benchmark->toData();
        $render = static fn () => Table::render($rows);
        $table  = $render();
        $format = measure(30, $render, static fn ($value) => check($value === $table, 'Changed formatting'));
    }
    verifyTable($table, $count, $legacy);
    $console = measure(30, $benchmark->toConsole(...), static function () use ($benchmark, $rows, $count, $legacy, &$calls) {
        check($benchmark->toData() === $rows && $calls === ($legacy ? 0 : $count * 10), 'Unexpected recomputation');
    });

    return [$format, $console, $table];
}

function repeatedReads(bool $legacy): array
{
    $calls     = [0, 0];
    $benchmark = bench()->iterations(100)->compare(
        static function () use (&$calls) { $calls[0]++; },
        static function () use (&$calls) { $calls[1]++; },
    );
    if ($legacy) {
        $benchmark->disableProgressBar();
    }
    $rows = $benchmark->toData();
    $data = measure(10000, $benchmark->toData(...), static function ($value) use ($rows, &$calls) {
        check($value === $rows, 'Unstable data');
        verifyCalls($calls, 2, 100);
    });
    $assert = measure(10000, $benchmark->toAssert(...), static function (AssertService $value) use (&$calls) {
        verifyCalls($calls, 2, 100);
    });

    $results = ['P4.data' => $data, 'P4.assert' => $assert];
    if (! $legacy) {
        $results['P4.limits'] = measure(
            10000,
            static fn () => $benchmark->toAssert()->toBeP50Time()->toBeP95Time()->toBeMaxTime(),
            static function (AssertService $value) use (&$calls) {
                verifyCalls($calls, 2, 100);
            }
        );
    }

    return $results;
}

function verifyOrder(bool $legacy, int $warmup): void
{
    $order     = [];
    $benchmark = bench()->iterations(3)->compare(
        static function ($i) use (&$order) { $order[] = "A$i"; },
        static function ($i) use (&$order) { $order[] = "B$i"; },
    );
    if ($legacy) {
        $benchmark->disableProgressBar();
    }
    if ($warmup) {
        $benchmark->warmup(2);
    }
    $benchmark->toData();

    $expected = $legacy
        ? ($warmup ? 'A1 A2 A3 A4 A5 B1 B2 B3 B4 B5' : 'A1 A2 A3 B1 B2 B3')
        : ($warmup ? 'A1 B1 B2 A2 A3 B3 B4 A4 A5 B5' : 'A1 B1 B2 A2 A3 B3');
    check(implode(' ', $order) === $expected, 'Wrong callback order');
}

function fullRun(int $size, int $warmup, bool $silent): array
{
    $calls     = [0, 0];
    $callbacks = [
        static function () use (&$calls) { $calls[0]++; },
        static function () use (&$calls) { $calls[1]++; },
    ];
    $run = static function () use ($callbacks, $size, $warmup, $silent) {
        $b = bench()->iterations($size)->compare(...$callbacks);
        if ($warmup) {
            $b->warmup($warmup);
        }
        if ($silent) {
            $b->disableProgressBar();
        }

        return $b->toData();
    };

    $batch = $size === 100 ? 10 : 1;

    return measure($batch, $run, static function ($data) use (&$calls, $size, $warmup, $batch) {
        verifyCalls($calls, 2, ($size + $warmup) * $batch);
        check(array_keys($data) === [0, 1], 'Unexpected case order');
        if (! class_exists(ResultService::class)) {
            check(array_column($data, 'sampleCount') === [$size, $size], 'Wrong number of measured calls');
        }
        $calls = [0, 0];
    });
}

function runScenarios(array $groups, bool $legacy): array
{
    $results = $tables = [];
    foreach ($groups as $group) {
        switch ($group) {
            case 'P1':
                foreach ([1, 2, 20] as $count) {
                    $results["P1.$count.named"] = preparation($count, true);
                    $results["P1.$count.array"] = preparation($count, false);
                }
                break;
            case 'P2':
                verifyResults(calculation(samples(2, 10))(), fixtureResults($legacy));
                $results['P2.controls'] = calculate([
                    [0], [7], [1, 3], [4, 1, 3, 2], [1, 1, 1, 9, 10], range(1, 10), range(1, 20),
                    [...array_fill(0, 99, 1), 500],
                    [...array_fill(0, 95, 1), ...array_fill(0, 5, 500)],
                    [...array_fill(0, 94, 1), ...array_fill(0, 6, 500)],
                ], $legacy);
                foreach ([[2, 10], [2, 20], [2, 100], [20, 10000]] as [$count, $size]) {
                    $results["P2.$count.$size"] = calculate(samples($count, $size), $legacy, $size === 10000 ? 1 : 100);
                }
                break;
            case 'P3':
                foreach ([2, 20] as $count) {
                    [$results["P3.$count.format"], $results["P3.$count.console"], $tables[]] = presentation($count, $legacy);
                }
                break;
            case 'P4':
                $results += repeatedReads($legacy);
                break;
            case 'P5':
                verifyOrder($legacy, 0);
                verifyOrder($legacy, 2);
                foreach ([100, 10000] as $size) {
                    foreach ([0, 2] as $warmup) {
                        $results["P5.$size.$warmup"] = fullRun($size, $warmup, false);
                        if ($legacy) {
                            $results["P5.$size.$warmup.silent"] = fullRun($size, $warmup, true);
                        }
                    }
                }
                break;
            default:
                throw new InvalidArgumentException('Unknown scenario');
        }
    }

    $settings = [
        'php'     => PHP_VERSION,
        'opcache' => ini_get('opcache.enable_cli'),
        'jit'     => ini_get('opcache.jit'),
        'xdebug'  => ini_get('xdebug.mode'),
        'warmups' => WARMUPS,
        'series'  => SERIES,
    ];

    return compact('results', 'tables', 'legacy', 'settings');
}

function runIsolated(string $root, string $groups): void
{
    $stdout  = tmpfile();
    $stderr  = tmpfile();
    $command = [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'xdebug.start_with_request=no', __FILE__, $root, $groups, 'worker'];
    $process = proc_open($command, [1 => $stdout, 2 => $stderr], $pipes);
    $exit    = proc_close($process);
    rewind($stdout);
    rewind($stderr);
    if ($exit !== 0) {
        fseek($stderr, max(0, fstat($stderr)['size'] - 1200));
        throw new RuntimeException(stream_get_contents($stderr));
    }

    // The worker writes its JSON report on the last line after any tables.
    $json = '';
    while (($line = fgets($stdout)) !== false) {
        $json = $line;
    }
    rewind($stdout);

    $run     = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    $console = $run['legacy'] ? $stderr : $stdout;
    foreach ($run['tables'] as $table) {
        $expected = str_repeat($table, 30 * (SERIES + WARMUPS));
        check(stream_get_contents($console, strlen($expected)) === $expected, 'Console bytes differ');
    }
    check(stream_get_contents($stdout) === $json, 'Unexpected stdout');
    if (! $run['legacy'] || ! str_contains($groups, 'P5')) {
        check(stream_get_contents($stderr) === '', 'Unexpected stderr');
    }

    $run['tables'] = array_map(static fn ($table) => hash('sha256', $table), $run['tables']);
    echo json_encode($run, JSON_THROW_ON_ERROR), PHP_EOL;
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    selfCheck();
    $root   = $argv[1] ?? dirname(__DIR__, 2);
    $groups = $argv[2] ?? 'P1,P2,P3,P4,P5';

    if (isset($argv[3])) {
        require $root . '/vendor/autoload.php';
        echo json_encode(runScenarios(explode(',', $groups), class_exists(ResultService::class)), JSON_THROW_ON_ERROR);
    } else {
        runIsolated($root, $groups);
    }
}
