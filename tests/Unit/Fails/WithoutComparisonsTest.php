<?php

declare(strict_types=1);

test('the empty console message is the only output', function () {
    expect(benchmarkOutput('bench()->compare([])->toConsole();'))
        ->toBe(['', '[INFO] No comparisons were made.' . PHP_EOL]);
});
