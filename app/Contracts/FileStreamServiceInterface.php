<?php

declare(strict_types=1);

namespace App\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface FileStreamServiceInterface
{
    /**
     * @param  array<string, string|int>  $headers
     */
    public function stream(string $path, string $contentType, array $headers = []): StreamedResponse;
}
