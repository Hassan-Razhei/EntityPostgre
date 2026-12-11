<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property int|null $duration_ms
 * @property string $format
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Video extends Entity
{
    protected $table = 'videos';

    protected $fillable = [
        'title',
        'code',
        'slug',
        'status',
        'is_restricted',
        'duration_ms',
        'duration',
        'format',
        'video_codec',
        'audio_codec',
        'description',
        'cover_path',
        'file_path',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_restricted' => 'boolean',
        ];
    }

    /**
     * توافقية: duration بالثواني ← duration_ms.
     */
    public function getDurationAttribute(): ?int
    {
        return $this->duration_ms !== null ? (int) round($this->duration_ms / 1000) : null;
    }

    public function setDurationAttribute($value): void
    {
        $this->attributes['duration_ms'] = $value !== null ? (int) round($value * 1000) : null;
    }
}
