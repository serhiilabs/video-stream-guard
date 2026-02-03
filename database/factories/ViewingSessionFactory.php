<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SessionConfig;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ViewingSession>
 */
final class ViewingSessionFactory extends Factory
{
    protected $model = ViewingSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'token' => Str::random(SessionConfig::tokenLength()),
            'ip_address' => $this->faker->ipv4(),
            'user_agent_hash' => hash(SessionConfig::hashAlgorithm(), $this->faker->userAgent()),
            'expires_at' => now()->addMinutes((int) config('streaming.session_ttl')),
            'last_segment' => 0,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinutes(1),
        ]);
    }

    public function forVideo(Video $video): static
    {
        return $this->state(fn (array $attributes): array => [
            'video_id' => $video->id,
        ]);
    }

    public function withFingerprint(string $ipAddress, string $userAgent): static
    {
        return $this->state(fn (array $attributes): array => [
            'ip_address' => $ipAddress,
            'user_agent_hash' => hash(SessionConfig::hashAlgorithm(), $userAgent),
        ]);
    }
}
