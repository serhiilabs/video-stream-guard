<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ViewingSessionServiceInterface;
use App\Data\CreateSessionData;
use App\Http\Requests\CreateSessionRequest;
use App\Http\Resources\ViewingSessionResource;
use App\Models\Video;

final class VideoSessionController extends Controller
{
    public function __construct(
        private readonly ViewingSessionServiceInterface $sessionService,
    ) {}

    public function store(CreateSessionRequest $request, Video $video): ViewingSessionResource
    {
        $session = $this->sessionService->create(
            $video,
            CreateSessionData::fromRequest($request),
        );

        return new ViewingSessionResource($session);
    }
}
