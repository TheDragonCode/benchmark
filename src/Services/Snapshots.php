<?php

declare(strict_types=1);

namespace DragonCode\Benchmark\Services;

use const DIRECTORY_SEPARATOR;
use const SCANDIR_SORT_NONE;

use RuntimeException;

use function bin2hex;
use function fclose;
use function fflush;
use function file_exists;
use function file_get_contents;
use function fopen;
use function fwrite;
use function getcwd;
use function hash;
use function in_array;
use function is_dir;
use function is_file;
use function is_finite;
use function is_float;
use function is_int;
use function is_link;
use function json_decode;
use function link;
use function mkdir;
use function preg_match;
use function random_bytes;
use function scandir;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function substr;
use function unlink;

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
        $source     = str_ends_with($relative, '.php') ? substr($relative, 0, -4) : '~' . hash('sha256', $file);
        $this->path = "$directory/{$source}_$line";
    }

    public function baseline(int|string $name, float $time): ?float
    {
        $key = (string) $name;
        if (! preg_match('/^(?!(?:con|prn|aux|nul|com[0-9]|lpt[0-9])(?:\.|$))[a-z0-9_.-]{1,120}$/D', $key)) {
            $key = '~' . hash('sha256', $key);
        }

        $file = "$this->path/$key.snap";
        if (file_exists($file) || is_link($file)) {
            return $this->read($file);
        }

        if ($key !== (string) $name && is_dir($this->path)) {
            $entries = @scandir($this->path, SCANDIR_SORT_NONE);
            if ($entries === false) {
                throw new RuntimeException('Cannot list snapshot directory.');
            }
            if (in_array("$name.snap", $entries, true) && ! preg_match('/^~[a-f0-9]{64}$/D', (string) $name)) {
                throw new RuntimeException('Legacy snapshot detected. Migrate the baseline explicitly.');
            }
        }

        if (! is_finite($time) || $time < 0) {
            throw new RuntimeException('Invalid snapshot duration.');
        }
        if (! is_dir($this->path) && ! @mkdir($this->path, 0o777, true) && ! is_dir($this->path)) {
            throw new RuntimeException('Cannot create snapshot directory.');
        }

        // A JSON number must round-trip even when serialize_precision is reduced.
        $json = sprintf('{"version":1,"metric":"p50","unit":"ms","method":"type7","time":%.17H}', $time);

        return $this->publish($file, $json) ? null : $this->read($file);
    }

    private function publish(string $file, string $json): bool
    {
        $temporary = $this->path . '/' . bin2hex(random_bytes(12)) . '.tmp';
        $handle    = @fopen($temporary, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Cannot create snapshot.');
        }

        try {
            $written = @fwrite($handle, $json) === strlen($json) && @fflush($handle);
            if (! @fclose($handle) || ! $written) {
                throw new RuntimeException('Incomplete snapshot write.');
            }

            // Publish only complete files. A concurrent winner must never be replaced.
            if (@link($temporary, $file)) {
                return true;
            }
            if (! file_exists($file)) {
                throw new RuntimeException('Cannot publish snapshot. The directory must support hard links.');
            }

            return false;
        } finally {
            if (! @unlink($temporary)) {
                throw new RuntimeException('Cannot remove temporary snapshot.');
            }
        }
    }

    private function read(string $file): float
    {
        if (is_link($file) || ! is_file($file)) {
            throw new RuntimeException('Cannot read snapshot. Expected a regular file.');
        }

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
