<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\CreateSessionData;
use App\Models\Video;
use App\Models\ViewingSession;

interface ViewingSessionServiceInterface
{
    public function create(Video $video, CreateSessionData $data): ViewingSession;

    public function findByToken(string $token): ?ViewingSession;

    public function updateLastSegment(ViewingSession $session, int $segment): void;
}
