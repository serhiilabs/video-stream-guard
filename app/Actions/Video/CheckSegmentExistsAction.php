<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Models\Video;
use InvalidArgumentException;

final readonly class CheckSegmentExistsAction
{
    public function __construct(
        private GetSegmentPathAction $getSegmentPath,
    ) {}

    public function execute(Video $video, int $segment): bool
    {
        if ($segment < 0) {
            return false;
        }

        try {
            $path = $this->getSegmentPath->execute($video, $segment);

            return file_exists($path);
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
