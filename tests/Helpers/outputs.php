<?php

declare(strict_types=1);

function benchmarkOutput(string $script): array
{
    $code = <<<'PHP'
        require 'vendor/autoload.php';
        use Tests\Fixtures\TimedBenchmark;
        use function DragonCode\Benchmark\bench;

        PHP;

    $stdout  = tmpfile();
    $stderr  = tmpfile();
    $process = proc_open(
        [PHP_BINARY, '-d', 'xdebug.mode=off', '-r', $code . $script],
        [1 => $stdout, 2 => $stderr],
        $pipes,
        dirname(__DIR__, 2)
    );

    $exit = proc_close($process);
    rewind($stdout);
    rewind($stderr);
    $output = [stream_get_contents($stdout), stream_get_contents($stderr)];
    expect($exit)->toBe(0, $output[1]);

    return $output;
}

function expectedTable(string $name): string
{
    $path = __DIR__ . '/../.pest/snapshots/Unit/Result/ToConsoleTest/' . $name . '.snap';

    return preg_replace('/\R/', PHP_EOL, file_get_contents($path));
}
