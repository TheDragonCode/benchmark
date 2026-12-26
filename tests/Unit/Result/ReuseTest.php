<?php

declare(strict_types=1);

use DragonCode\Benchmark\Exceptions\ValueIsNotCallableException;

use function DragonCode\Benchmark\bench;

test('only successful measurement settings invalidate completed data', function (string $method, int $extra) {
    $calls = 0;
    $b     = bench()->iterations(2)->compare(foo: static function () use (&$calls) {
        $calls++;
    });
    $first = $b->toData();

    expect($b->toData())->toBe($first)
        ->and($b->snapshots(directory: 'other')->toData())->toBe($first)
        ->and(fn () => $b->compare(['bar' => fn () => null, 'bad' => false]))->toThrow(ValueIsNotCallableException::class)
        ->and($b->toData())->toBe($first)
        ->and($calls)->toBe(2);

    match ($method) {
        'compare'    => $b->compare(bar: static fn () => null),
        'iterations' => $b->iterations(3),
        'warmup'     => $b->warmup(2),
        default      => $b->$method(static fn () => null),
    };

    $next = $b->toData();
    expect($next['foo'])->not->toBe($first['foo'])
        ->and($b->toData())->toBe($next)
        ->and($calls)->toBe(2 + $extra);
})->with([
    ['compare', 2], ['iterations', 3], ['warmup', 4],
    ['before', 2], ['beforeEach', 2], ['afterEach', 2], ['after', 2],
]);

test('a failed attempt propagates the original error and retries from scratch', function (string $stage) {
    $events  = [];
    $failure = new LogicException('interrupted');
    $fail    = true;
    $record  = function (string $event) use (&$events, &$fail, $failure, $stage) {
        $events[] = $event;
        if ($fail && $event === $stage) {
            $fail = false;

            throw $failure;
        }
    };
    $b = bench()->iterations(2)
        ->before(fn ($key) => $record("open$key"))
        ->beforeEach(fn ($key, $i) => $record("prepare$key$i"))
        ->afterEach(fn ($key, $i) => $record("record$key$i"))
        ->after(fn ($key) => $record("close$key"))
        ->compare(A: fn ($i) => $record("A$i"), B: fn ($i) => $record("B$i"));

    $full = [
        'openA', 'openB', 'prepareA1', 'A1', 'recordA1', 'prepareB1', 'B1', 'recordB1',
        'prepareB2', 'B2', 'recordB2', 'prepareA2', 'A2', 'recordA2', 'closeA', 'closeB',
    ];

    try {
        $b->toData();
        test()->fail('Expected interruption');
    } catch (LogicException $e) {
        expect($e)->toBe($failure);
    }
    expect($events)->toBe(array_slice($full, 0, array_search($stage, $full, true) + 1));

    $events = [];
    $data   = $b->toData();
    expect($data['A']->sampleCount)->toBe(2)
        ->and($b->toData())->toBe($data)
        ->and($events)->toBe($full);
})->with(['openB', 'prepareB2', 'B2', 'recordB2', 'closeA']);
