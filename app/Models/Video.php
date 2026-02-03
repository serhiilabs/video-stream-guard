<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $title
 * @property string|null $source_path
 * @property string $path
 * @property int|null $duration
 * @property int|null $segments_count
 */
final class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'title',
        'source_path',
        'path',
        'duration',
        'segments_count',
    ];

    protected $casts = [
        'duration' => 'integer',
        'segments_count' => 'integer',
    ];

    /**
     * @return HasMany<ViewingSession, $this>
     */
    public function viewingSessions(): HasMany
    {
        return $this->hasMany(ViewingSession::class);
    }
}
