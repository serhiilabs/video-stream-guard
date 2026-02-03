<?php

declare(strict_types=1);

use App\Models\Video;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function (): void {
    $this->sourcePath = storage_path('app/source');
    $this->videosPath = storage_path('app/videos');

    if (! is_dir($this->sourcePath)) {
        mkdir($this->sourcePath, 0755, true);
    }
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('app/source'));
    File::deleteDirectory(storage_path('app/videos'));
});

test('fails when source file not found', function (): void {
    $video = Video::factory()->create(['source_path' => 'nonexistent.mp4']);

    $this->artisan('video:convert', ['video' => $video->id])
        ->expectsOutputToContain('Source file not found')
        ->assertExitCode(1);
});

test('throws exception when video not found', function (): void {
    $this->expectException(ModelNotFoundException::class);

    $this->artisan('video:convert', ['video' => '00000000-0000-0000-0000-000000000000']);
});

test('converts video successfully with mocked ffmpeg', function (): void {
    $video = Video::factory()->create(['source_path' => 'test.mp4']);

    file_put_contents($this->sourcePath.'/test.mp4', 'fake video content');

    Process::fake([
        '*ffmpeg*' => Process::result(output: '', errorOutput: ''),
        '*ffprobe*' => Process::result(output: '120.5'),
    ]);

    $outputDir = $this->videosPath.'/'.$video->id;

    $this->artisan('video:convert', ['video' => $video->id])
        ->expectsOutputToContain('Converting')
        ->assertSuccessful();

    Process::assertRan(fn ($process) => str_contains(implode(' ', $process->command), 'ffmpeg'));
});

test('fails when ffmpeg conversion fails', function (): void {
    $video = Video::factory()->create(['source_path' => 'test.mp4']);

    file_put_contents($this->sourcePath.'/test.mp4', 'fake video content');

    Process::fake([
        '*ffmpeg*' => Process::result(
            output: '',
            errorOutput: 'FFmpeg error: codec not found',
            exitCode: 1
        ),
    ]);

    $this->artisan('video:convert', ['video' => $video->id])
        ->expectsOutputToContain('FFmpeg conversion failed')
        ->assertExitCode(1);
});

test('handles ffprobe failure gracefully', function (): void {
    $video = Video::factory()->create(['source_path' => 'test.mp4']);

    file_put_contents($this->sourcePath.'/test.mp4', 'fake video content');

    Process::fake([
        '*ffmpeg*' => Process::result(output: '', errorOutput: ''),
        '*ffprobe*' => Process::result(output: '', errorOutput: 'error', exitCode: 1),
    ]);

    $this->artisan('video:convert', ['video' => $video->id])
        ->assertSuccessful();

    $video->refresh();
    expect($video->duration)->toBeNull();
});

test('outputs conversion info message', function (): void {
    $video = Video::factory()->create(['path' => 'test.mp4', 'title' => 'My Test Video']);

    file_put_contents($this->sourcePath.'/test.mp4', 'fake video content');

    Process::fake([
        '*ffmpeg*' => Process::result(output: '', errorOutput: ''),
        '*ffprobe*' => Process::result(output: '60'),
    ]);

    $this->artisan('video:convert', ['video' => $video->id])
        ->expectsOutputToContain('Converting My Test Video to HLS');
});
