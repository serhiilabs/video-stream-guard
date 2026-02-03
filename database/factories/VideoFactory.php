<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StreamingConfig;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
final class VideoFactory extends Factory
{
    protected $model = Video::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $segmentsCount = $this->faker->numberBetween(5, 100);
        $segmentDuration = StreamingConfig::DEFAULT_SEGMENT_DURATION_SECONDS->value;

        return [
            'title' => $this->faker->sentence(3),
            'source_path' => $this->faker->uuid().'.mp4',
            'path' => 'videos/'.$this->faker->uuid(),
            'duration' => $segmentsCount * $segmentDuration,
            'segments_count' => $segmentsCount,
        ];
    }
}
