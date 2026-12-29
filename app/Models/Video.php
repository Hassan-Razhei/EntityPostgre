<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property string|null $event_code
 * @property string|null $copy_symbol
 * @property string|null $base_video_id
 * @property int $keep_priority
 * @property Carbon|null $file_last_modified_at
 * @property string|null $folder
 * @property string|null $animated_preview_path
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
        'event_code',
        'copy_symbol',
        'base_video_id',
        'keep_priority',
        'file_last_modified_at',
        'folder',
        'animated_preview_path',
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
            'keep_priority' => 'integer',
            'file_last_modified_at' => 'datetime',
        ];
    }

    /**
     * الفيديو الأساس الذي تتبعه هذه النسخة.
     */
    public function baseVideo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'base_video_id');
    }

    /**
     * النسخ المرتبطة بهذا الفيديو الأساس.
     */
    public function copies(): HasMany
    {
        return $this->hasMany(self::class, 'base_video_id');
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
