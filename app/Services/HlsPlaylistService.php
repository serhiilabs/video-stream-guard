<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Video\GetPlaylistPathAction;
use App\Contracts\HlsPlaylistServiceInterface;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Support\Facades\URL;
use RuntimeException;

final readonly class HlsPlaylistService implements HlsPlaylistServiceInterface
{
    public function __construct(
        private GetPlaylistPathAction $getPlaylistPath,
    ) {}

    public function generatePlaylist(Video $video, ViewingSession $session): string
    {
        $playlistPath = $this->getPlaylistPath->execute($video);
        $content = $this->readPlaylistFile($playlistPath);

        return $this->processPlaylistLines($content, $session);
    }

    private function readPlaylistFile(string $path): string
    {
        if (! file_exists($path)) {
            throw new RuntimeException('Playlist file not found');
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('Failed to read playlist file');
        }

        return $content;
    }

    private function processPlaylistLines(string $content, ViewingSession $session): string
    {
        $lines = explode("\n", $content);
        $result = [];

        foreach ($lines as $line) {
            $result[] = $this->isSegmentLine($line)
                ? $this->generateSignedSegmentUrl($session, $this->extractSegmentNumber($line))
                : $line;
        }

        return implode("\n", $result);
    }

    public function generateSignedSegmentUrl(ViewingSession $session, int $segment): string
    {
        return URL::temporarySignedRoute(
            'stream.segment',
            now()->addSeconds((int) config('streaming.segment_url_ttl')),
            [
                'token' => $session->token,
                'segment' => $segment,
            ],
        );
    }

    private function isSegmentLine(string $line): bool
    {
        $trimmed = trim($line);

        return str_starts_with($trimmed, 'segment_') && str_ends_with($trimmed, '.ts');
    }

    private function extractSegmentNumber(string $line): int
    {
        preg_match('/segment_(\d+)\.ts/', $line, $matches);

        return (int) ($matches[1] ?? 0);
    }
}
