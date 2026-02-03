<?php

declare(strict_types=1);

use App\Actions\Video\ResolveSecurePathAction;
use App\Models\Video;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->action = app(ResolveSecurePathAction::class);
});

afterEach(function (): void {
    $testPath = storage_path('app/videos/test-video');
    if (is_dir($testPath)) {
        File::deleteDirectory($testPath);
    }
    $testPath2 = storage_path('app/videos/test');
    if (is_dir($testPath2)) {
        File::deleteDirectory($testPath2);
    }
});

test('generates correct path', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $path = $this->action->execute($video, 'playlist.m3u8');

    expect($path)->toEndWith('videos/test-video/playlist.m3u8');
});

test('throws exception for path traversal attempt', function (): void {
    $video = Video::factory()->create(['path' => '../../../etc/passwd']);

    $this->action->execute($video, 'playlist.m3u8');
})->throws(InvalidArgumentException::class, 'directory traversal');

test('throws exception for absolute path', function (): void {
    $video = Video::factory()->create(['path' => '/etc/passwd']);

    $this->action->execute($video, 'playlist.m3u8');
})->throws(InvalidArgumentException::class, 'directory traversal');

test('throws exception for double dot path traversal', function (): void {
    $video = Video::factory()->create(['path' => 'videos/../../../etc']);

    $this->action->execute($video, 'playlist.m3u8');
})->throws(InvalidArgumentException::class, 'directory traversal');

test('handles url encoded characters in path', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test%20folder']);

    $path = storage_path('app/videos/test%20folder');
    if (! is_dir($path)) {
        mkdir($path, 0755, true);
    }

    $result = $this->action->execute($video, 'playlist.m3u8');

    expect($result)->toContain('test%20folder');

    File::deleteDirectory($path);
});

test('normalizes multiple slashes in path', function (): void {
    $video = Video::factory()->create(['path' => 'videos///test///subfolder']);

    $path = storage_path('app/videos/test/subfolder');
    if (! is_dir($path)) {
        mkdir($path, 0755, true);
    }

    $result = $this->action->execute($video, 'playlist.m3u8');

    expect($result)->toContain('videos/test/subfolder/playlist.m3u8');

    File::deleteDirectory(storage_path('app/videos/test'));
});

test('throws exception for empty path after normalization', function (): void {
    $video = Video::factory()->create(['path' => '']);

    $this->action->execute($video, 'playlist.m3u8');
})->throws(InvalidArgumentException::class, 'empty path');
