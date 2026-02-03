<?php

declare(strict_types=1);

use App\Actions\Video\GetSegmentPathAction;
use App\Enums\StreamingConfig;
use App\Models\Video;

beforeEach(function (): void {
    $this->action = app(GetSegmentPathAction::class);
});

test('generates correct segment path with padding', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $path = $this->action->execute($video, 5);

    expect($path)->toEndWith('segment_005.ts');
});

test('generates segment path with correct padding for double digits', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $path = $this->action->execute($video, 42);
    $padding = StreamingConfig::SEGMENT_FILENAME_PADDING->value;

    expect($path)->toEndWith('segment_042.ts')
        ->and($padding)->toBe(3);
});

test('throws exception for negative segment number', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $this->action->execute($video, -1);
})->throws(InvalidArgumentException::class, 'Segment number cannot be negative');

test('segment path includes correct segment number', function (): void {
    $video = Video::factory()->create(['path' => 'videos/test-video']);

    $path0 = $this->action->execute($video, 0);
    $path99 = $this->action->execute($video, 99);
    $path100 = $this->action->execute($video, 100);

    expect($path0)->toEndWith('segment_000.ts')
        ->and($path99)->toEndWith('segment_099.ts')
        ->and($path100)->toEndWith('segment_100.ts');
});
