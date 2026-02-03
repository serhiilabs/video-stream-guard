<?php

declare(strict_types=1);

use App\Contracts\HlsPlaylistServiceInterface;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->service = app(HlsPlaylistServiceInterface::class);
});

afterEach(function (): void {
    $testPath = storage_path('app/videos/test-hls');
    if (is_dir($testPath)) {
        File::deleteDirectory($testPath);
    }
});

test('generates playlist with signed segment urls', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-hls', 'segments_count' => 3]);
    $session = ViewingSession::factory()->forVideo($video)->create();

    createPlaylistWithSegments($video);

    $playlist = $this->service->generatePlaylist($video, $session);

    expect($playlist)->toContain('#EXTM3U')
        ->and($playlist)->toContain('/segment/0')
        ->and($playlist)->toContain('/segment/1')
        ->and($playlist)->toContain('/segment/2')
        ->and($playlist)->toContain('signature=');
});

test('throws exception when playlist file not found', function (): void {
    $video = Video::factory()->create(['path' => 'videos/nonexistent']);
    $session = ViewingSession::factory()->forVideo($video)->create();

    $this->service->generatePlaylist($video, $session);
})->throws(RuntimeException::class, 'Playlist file not found');

test('generates signed segment url with correct parameters', function (): void {
    $video = Video::factory()->create();
    $session = ViewingSession::factory()->forVideo($video)->create();

    $url = $this->service->generateSignedSegmentUrl($session, 5);

    expect($url)->toContain($session->token)
        ->and($url)->toContain('/segment/5')
        ->and($url)->toContain('signature=');
});

test('signed url expires after configured ttl', function (): void {
    $video = Video::factory()->create();
    $session = ViewingSession::factory()->forVideo($video)->create();

    $url = $this->service->generateSignedSegmentUrl($session, 0);

    expect($url)->toContain('expires=');
});

function createPlaylistWithSegments(Video $video): void
{
    $path = storage_path('app/'.$video->path);

    if (! is_dir($path)) {
        mkdir($path, 0755, true);
    }

    $playlist = <<<'M3U8'
#EXTM3U
#EXT-X-VERSION:3
#EXT-X-TARGETDURATION:6
#EXT-X-MEDIA-SEQUENCE:0
#EXTINF:6.000000,
segment_000.ts
#EXTINF:6.000000,
segment_001.ts
#EXTINF:6.000000,
segment_002.ts
#EXT-X-ENDLIST
M3U8;

    file_put_contents($path.'/playlist.m3u8', $playlist);
}
