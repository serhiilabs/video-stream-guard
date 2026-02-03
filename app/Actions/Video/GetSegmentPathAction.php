<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Enums\StreamingConfig;
use App\Models\Video;
use InvalidArgumentException;

final readonly class GetSegmentPathAction
{
    public function __construct(
        private ResolveSecurePathAction $resolveSecurePath,
    ) {}

    public function execute(Video $video, int $segment): string
    {
        if ($segment < 0) {
            throw new InvalidArgumentException('Segment number cannot be negative');
        }

        $padding = StreamingConfig::SEGMENT_FILENAME_PADDING->value;
        $segmentFile = 'segment_'.str_pad((string) $segment, $padding, '0', STR_PAD_LEFT).'.ts';

        return $this->resolveSecurePath->execute($video, $segmentFile);
    }
}
