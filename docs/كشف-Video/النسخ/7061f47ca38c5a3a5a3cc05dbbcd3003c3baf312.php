<?php

namespace App\Models;


/**
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property int|null $duration_ms
 * @property string $format
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $file_path
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Video extends Entity
{
    protected $table = 'videos';

    protected $fillable = [
        'title',
        'code',
        'slug',
        'status',
        'duration_ms',
        'duration',
        'format',
        'video_codec',
        'audio_codec',
        'description',
        'cover_path',
        'file_path',
        'created_at',
        'updated_at'
    ];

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
