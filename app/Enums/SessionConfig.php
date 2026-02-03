<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionConfig: int
{
    case TOKEN_LENGTH = 64;

    public static function hashAlgorithm(): string
    {
        return 'sha256';
    }

    public static function tokenLength(): int
    {
        return self::TOKEN_LENGTH->value;
    }
}
