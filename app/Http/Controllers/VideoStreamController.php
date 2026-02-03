<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Video\CheckSegmentExistsAction;
use App\Actions\Video\GetSegmentPathAction;
use App\Contracts\FileStreamServiceInterface;
use App\Contracts\HlsPlaylistServiceInterface;
use App\Contracts\ViewingSessionServiceInterface;
use App\Enums\HttpHeader;
use App\Http\Requests\StreamSegmentRequest;
use App\Models\ViewingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class VideoStreamController extends Controller
{
    public function __construct(
        private readonly HlsPlaylistServiceInterface $playlistService,
        private readonly ViewingSessionServiceInterface $sessionService,
        private readonly FileStreamServiceInterface $fileStream,
        private readonly CheckSegmentExistsAction $checkSegmentExists,
        private readonly GetSegmentPathAction $getSegmentPath,
    ) {}

    public function playlist(Request $request): Response
    {
        /** @var ViewingSession $session */
        $session = $request->attributes->get('viewing_session');

        $playlist = $this->playlistService->generatePlaylist($session->video, $session);

        return response($playlist, Response::HTTP_OK, [
            'Content-Type' => HttpHeader::CONTENT_TYPE_HLS_PLAYLIST->value,
            'Cache-Control' => HttpHeader::CACHE_CONTROL_NO_STORE->value,
        ]);
    }

    public function segment(StreamSegmentRequest $request, string $token, int $segment): StreamedResponse|JsonResponse
    {
        /** @var ViewingSession $session */
        $session = $request->attributes->get('viewing_session');

        if (! $this->checkSegmentExists->execute($session->video, $segment)) {
            return response()->json(['error' => 'Segment not found'], Response::HTTP_NOT_FOUND);
        }

        $this->sessionService->updateLastSegment($session, $segment);

        $path = $this->getSegmentPath->execute($session->video, $segment);

        return $this->fileStream->stream($path, HttpHeader::CONTENT_TYPE_MPEG_TS->value, [
            'Cache-Control' => HttpHeader::CACHE_CONTROL_NO_STORE->value,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
