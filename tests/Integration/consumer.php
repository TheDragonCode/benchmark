<?php

declare(strict_types=1);

use DragonCode\Benchmark\Benchmark;
use DragonCode\Benchmark\Data\ResultData;
use DragonCode\Benchmark\Exceptions\NoComparisonsException;

use function DragonCode\Benchmark\bench;

if (function_exists('DragonCode\Benchmark\bench') || class_exists(Composer\Autoload\ClassLoader::class, false)) {
    throw new RuntimeException('An autoloader was already active.');
}
if (! extension_loaded('mbstring') || ! function_exists('mb_str_pad') || ! function_exists('hrtime')) {
    throw new RuntimeException('Native timing and multibyte functions are required.');
}

require getcwd() . '/vendor/autoload.php';

if (class_exists(Pest\TestSuite::class) || class_exists(Tests\Fixtures\TimedBenchmark::class)) {
    throw new RuntimeException('Development dependencies leaked into the consumer.');
}

$empty = Benchmark::make();
if ($empty->toData() !== []) {
    throw new RuntimeException('Expected an empty result.');
}
$empty->toConsole();
try {
    $empty->toAssert();
    throw new RuntimeException('Empty comparisons should fail.');
} catch (NoComparisonsException) {
}

$calls    = 0;
$callback = static function () use (&$calls) {
    $calls++;
};
$benchmark = bench()->iterations(count: 2)->warmup()
    ->compare([9 => $callback])->compare(Пример: $callback);

$benchmark->toAssert()->toBeP50Time()->toBeP95Time()->toBeMaxTime();
$data = $benchmark->toData();
$benchmark->toConsole();

if ($calls !== 6 || array_keys($data) !== [9, 'Пример'] || $benchmark->toData() !== $data) {
    throw new RuntimeException('Unexpected registration or repeated execution.');
}

foreach ($data as $row) {
    if (! $row instanceof ResultData || $row->sampleCount !== 2 || $row->p50->time > $row->p95->time || $row->p95->time > $row->max->time) {
        throw new RuntimeException('Invalid timing result.');
    }
}
