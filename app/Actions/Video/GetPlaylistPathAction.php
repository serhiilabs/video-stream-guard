<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Models\Video;

final readonly class GetPlaylistPathAction
{
    public function __construct(
        private ResolveSecurePathAction $resolveSecurePath,
    ) {}

    public function execute(Video $video): string
    {
        return $this->resolveSecurePath->execute($video, 'playlist.m3u8');
    }
}
