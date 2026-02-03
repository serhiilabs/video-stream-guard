<?php

declare(strict_types=1);

namespace App\Actions\Video;

final readonly class ConversionPaths
{
    public function __construct(
        public string $source,
        public string $outputDir,
        public string $playlist,
        public string $segmentPattern,
    ) {}
}
