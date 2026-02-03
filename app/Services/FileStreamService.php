<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\FileStreamServiceInterface;
use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class FileStreamService implements FileStreamServiceInterface
{
    /**
     * @param  array<string, string|int>  $headers
     */
    public function stream(string $path, string $contentType, array $headers = []): StreamedResponse
    {
        $fileSize = filesize($path);

        if ($fileSize === false) {
            throw new RuntimeException('Failed to get file size: '.$path);
        }

        $responseHeaders = array_merge([
            'Content-Type' => $contentType,
            'Content-Length' => $fileSize,
        ], $headers);

        return response()->stream(
            fn () => $this->outputFile($path),
            Response::HTTP_OK,
            $responseHeaders,
        );
    }

    private function outputFile(string $path): void
    {
        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new RuntimeException('Failed to open file: '.$path);
        }

        try {
            fpassthru($stream);
        } finally {
            fclose($stream);
        }
    }
}
