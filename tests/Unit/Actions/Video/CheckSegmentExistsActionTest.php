<?php

declare(strict_types=1);

use App\Actions\Video\CheckSegmentExistsAction;
use App\Models\Video;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->action = app(CheckSegmentExistsAction::class);
});

afterEach(function (): void {
    $testPath = storage_path('app/videos/test-video');
    if (is_dir($testPath)) {
        File::deleteDirectory($testPath);
    }
});

test('returns true when segment file exists', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $path = storage_path('app/videos/test-video');
    mkdir($path, 0755, true);
    file_put_contents($path.'/segment_000.ts', 'test');

    expect($this->action->execute($video, 0))->toBeTrue();
});

test('returns false when segment file does not exist', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    expect($this->action->execute($video, 999))->toBeFalse();
});

test('returns false for negative segment', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    expect($this->action->execute($video, -1))->toBeFalse();
});
