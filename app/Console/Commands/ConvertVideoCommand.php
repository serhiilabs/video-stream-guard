<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Video\ConversionResult;
use App\Actions\Video\ConvertVideoAction;
use App\Exceptions\ConversionException;
use App\Models\Video;
use Illuminate\Console\Command;

final class ConvertVideoCommand extends Command
{
    protected $signature = 'video:convert {video : The video UUID}';

    protected $description = 'Convert a video to HLS format';

    public function handle(ConvertVideoAction $action): int
    {
        $video = $this->findVideo();

        $this->info("Converting {$video->title} to HLS...");

        try {
            $result = $action->execute($video);
        } catch (ConversionException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->updateVideo($video, $result);
        $this->info("Conversion complete: {$result->segmentsCount} segments created");

        return self::SUCCESS;
    }

    private function findVideo(): Video
    {
        /** @var string $videoId */
        $videoId = $this->argument('video');

        return Video::findOrFail($videoId);
    }

    private function updateVideo(Video $video, ConversionResult $result): void
    {
        $video->update([
            'path' => $result->outputPath,
            'duration' => $result->duration,
            'segments_count' => $result->segmentsCount,
        ]);
    }
}
