<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ViewingSessionServiceInterface;
use App\Data\CreateSessionData;
use App\Enums\SessionConfig;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Support\Str;

final readonly class ViewingSessionService implements ViewingSessionServiceInterface
{
    public function create(Video $video, CreateSessionData $data): ViewingSession
    {
        return ViewingSession::create([
            'video_id' => $video->id,
            'token' => Str::random(SessionConfig::tokenLength()),
            'ip_address' => $data->ipAddress,
            'user_agent_hash' => hash(SessionConfig::hashAlgorithm(), $data->userAgent),
            'expires_at' => now()->addMinutes((int) config('streaming.session_ttl')),
        ]);
    }

    public function findByToken(string $token): ?ViewingSession
    {
        return ViewingSession::with('video')
            ->where('token', $token)
            ->first();
    }

    public function updateLastSegment(ViewingSession $session, int $segment): void
    {
        $session->update(['last_segment' => $segment]);
    }
}
