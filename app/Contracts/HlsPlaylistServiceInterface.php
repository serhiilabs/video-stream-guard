<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Video;
use App\Models\ViewingSession;

interface HlsPlaylistServiceInterface
{
    public function generatePlaylist(Video $video, ViewingSession $session): string;

    public function generateSignedSegmentUrl(ViewingSession $session, int $segment): string;
}
