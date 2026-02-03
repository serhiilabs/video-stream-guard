<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Models\Video;
use InvalidArgumentException;

final readonly class ResolveSecurePathAction
{
    public function execute(Video $video, string $filename): string
    {
        $this->guardAgainstTraversal($video->path);

        $normalizedPath = $this->normalizePath($video->path);
        $basePath = storage_path('app');
        $fullPath = $basePath.'/'.$normalizedPath.'/'.$filename;

        $this->ensureWithinBasePath($fullPath, $basePath);

        return $fullPath;
    }

    private function guardAgainstTraversal(string $path): void
    {
        if (str_contains($path, '..') || str_starts_with($path, '/')) {
            throw new InvalidArgumentException('Invalid video path: directory traversal detected');
        }
    }

    private function normalizePath(string $path): string
    {
        $normalized = preg_replace('#/+#', '/', trim($path, '/'));

        if ($normalized === null || $normalized === '') {
            throw new InvalidArgumentException('Invalid video path: empty path');
        }

        return $normalized;
    }

    private function ensureWithinBasePath(string $fullPath, string $basePath): void
    {
        $realBasePath = realpath($basePath);
        if ($realBasePath === false) {
            throw new InvalidArgumentException('Base storage path does not exist');
        }

        $directory = dirname($fullPath);
        if (! is_dir($directory)) {
            return;
        }

        $realDirectory = realpath($directory);
        if ($realDirectory === false || ! str_starts_with($realDirectory, $realBasePath)) {
            throw new InvalidArgumentException('Invalid video path: directory traversal detected');
        }
    }
}
