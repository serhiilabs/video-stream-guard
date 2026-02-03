<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ConversionException extends RuntimeException
{
    public static function sourceNotFound(string $path): self
    {
        return new self("Source file not found: {$path}");
    }

    public static function directoryCreationFailed(string $path): self
    {
        return new self("Failed to create output directory: {$path}");
    }

    public static function ffmpegFailed(string $error): self
    {
        return new self("FFmpeg conversion failed: {$error}");
    }
}
