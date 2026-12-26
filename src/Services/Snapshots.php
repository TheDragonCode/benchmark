<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Services;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;

use RuntimeException;

use function fclose;
use function file_get_contents;
use function fopen;
use function fwrite;
use function getcwd;
use function hash;
use function is_dir;
use function is_file;
use function is_finite;
use function is_float;
use function is_int;
use function json_decode;
use function json_encode;
use function mkdir;
use function preg_match;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function substr;

/** @internal */
final readonly class Snapshots
{
    private const FORMAT = ['version' => 1, 'metric' => 'p50', 'unit' => 'ms', 'method' => 'type7'];

    private string $path;

    public function __construct(string $directory, string $file, int $line)
    {
        if ($directory === '') {
            throw new RuntimeException('An empty snapshot directory is invalid.');
        }

        $prefix     = getcwd() . DIRECTORY_SEPARATOR;
        $relative   = str_starts_with($file, $prefix) ? substr($file, strlen($prefix)) : hash('sha256', $file);
        $source     = str_ends_with($relative, '.php') ? substr($relative, 0, -4) : $relative;
        $this->path = "$directory/{$source}_$line";
    }

    public function baseline(int|string $name, float $time): ?float
    {
        $key = (string) $name;
        if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $key)) {
            $key = '~' . hash('sha256', $key);
        }

        $file = "$this->path/$key.snap";
        if (is_file($file)) {
            return $this->read($file);
        }

        if (! is_finite($time) || $time < 0) {
            throw new RuntimeException('Invalid snapshot duration.');
        }
        if (! is_dir($this->path) && ! @mkdir($this->path, 0o777, true) && ! is_dir($this->path)) {
            throw new RuntimeException('Cannot create snapshot directory.');
        }

        $json   = json_encode(self::FORMAT + ['time' => $time], JSON_THROW_ON_ERROR);
        $handle = @fopen($file, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Cannot create snapshot.');
        }

        try {
            if (fwrite($handle, $json) !== strlen($json)) {
                throw new RuntimeException('Incomplete snapshot write.');
            }
        } finally {
            fclose($handle);
        }

        return null;
    }

    private function read(string $file): float
    {
        $json = @file_get_contents($file);
        if ($json === false) {
            throw new RuntimeException('Cannot read snapshot.');
        }

        $data = json_decode($json, true);
        foreach (self::FORMAT as $field => $expected) {
            if (($data[$field] ?? null) !== $expected) {
                throw new RuntimeException('Incompatible or damaged p50 snapshot.');
            }
        }

        $time = $data['time'] ?? null;
        if ((! is_int($time) && ! is_float($time)) || ! is_finite($time) || $time < 0) {
            throw new RuntimeException('Invalid snapshot duration.');
        }

        return $time;
    }
}
