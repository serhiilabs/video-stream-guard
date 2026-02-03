<?php

declare(strict_types=1);

namespace App\Actions\Video;

final readonly class ConversionResult
{
    public function __construct(
        public ?int $duration,
        public int $segmentsCount,
        public string $outputPath,
    ) {}
}
