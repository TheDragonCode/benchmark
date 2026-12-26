<?php

declare(strict_types=1);

test('data keeps user output on its original streams', function () {
    expect(benchmarkOutput(<<<'PHP'
        bench()->iterations(1)->compare(function () {
            echo 'out';
            fwrite(STDERR, 'err');
        })->toData();
        PHP))->toBe(['out', 'err']);
});

test('a failed console run leaves only user output', function () {
    expect(benchmarkOutput(<<<'PHP'
        try {
            bench()->iterations(2)->compare(function ($i) {
                echo $i;
                if ($i === 2) throw new LogicException('interrupted');
            })->toConsole();
        } catch (LogicException $e) {
            echo $e->getMessage();
        }
        PHP))->toBe(['12interrupted', '']);
});
