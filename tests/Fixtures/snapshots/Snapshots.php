<?php

declare(strict_types=1);

namespace Tests\Fixtures\snapshots;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class Snapshots
{
    public readonly string $path;

    public function __construct()
    {
        $this->path = sys_get_temp_dir() . '/benchmark-' . bin2hex(random_bytes(12));
        mkdir($this->path, 0o700);
    }

    /** @return list<string> */
    public function files(): array
    {
        $paths = [];
        foreach ($this->entries() as $file) {
            if ($file->isFile()) {
                $paths[] = $file->getPathname();
            }
        }
        sort($paths);

        return $paths;
    }

    public function clean(): void
    {
        foreach ($this->entries() as $file) {
            $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->path);
    }

    private function entries(): RecursiveIteratorIterator
    {
        $directory = new RecursiveDirectoryIterator($this->path, FilesystemIterator::SKIP_DOTS);

        return new RecursiveIteratorIterator($directory, RecursiveIteratorIterator::CHILD_FIRST);
    }
}
