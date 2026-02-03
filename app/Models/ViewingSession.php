<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ViewingSessionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $video_id
 * @property string $token
 * @property string $ip_address
 * @property string $user_agent_hash
 * @property Carbon $expires_at
 * @property int $last_segment
 * @property-read Video $video
 */
final class ViewingSession extends Model
{
    /** @use HasFactory<ViewingSessionFactory> */
    use HasFactory;

    use HasUuids;
    use Prunable;

    protected $fillable = [
        'video_id',
        'token',
        'ip_address',
        'user_agent_hash',
        'expires_at',
        'last_segment',
    ];

    protected $attributes = [
        'last_segment' => 0,
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_segment' => 'integer',
    ];

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $pruneAfterMinutes = (int) config('streaming.prune_after_minutes');

        return self::where('expires_at', '<', now()->subMinutes($pruneAfterMinutes));
    }
}
