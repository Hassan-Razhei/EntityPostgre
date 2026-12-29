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
 * @property string|null $base_audio_id
 * @property int $keep_priority
 * @property Carbon|null $file_last_modified_at
 * @property string|null $folder
 * @property int|null $duration_ms
 * @property string $format
 * @property int|null $bitrate
 * @property int|null $sample_rate
 * @property int|null $file_size
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read float $duration_in_minutes
 * @property-read string $duration_formatted
 * @property-read string $bitrate_formatted
 * @property-read string $sample_rate_formatted
 */
class Audio extends Entity
{
    protected $table = 'audios';

    protected $fillable = [
        'title',
        'event_code',
        'copy_symbol',
        'base_audio_id',
        'keep_priority',
        'file_last_modified_at',
        'folder',
        'slug',
        'status',
        'is_restricted',
        'duration_ms',
        'duration',
        'bitrate',
        'sample_rate',
        'format',
        'bitrate',
        'sample_rate',
        'file_size',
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
     * التسجيل الأساس الذي تتبعه هذه النسخة.
     */
    public function baseAudio(): BelongsTo
    {
        return $this->belongsTo(self::class, 'base_audio_id');
    }

    /**
     * النسخ المرتبطة بهذا التسجيل الأساس.
     */
    public function copies(): HasMany
    {
        return $this->hasMany(self::class, 'base_audio_id');
    }

    /**
     * خصائص إضافية للصوت
     */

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

    public function getDurationInMinutesAttribute(): float
    {
        return (int) $this->duration_ms / 60000;
    }

    public function getDurationFormattedAttribute(): string
    {
        $totalSeconds = (int) floor(((int) $this->duration_ms) / 1000);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getBitrateFormattedAttribute(): string
    {
        return $this->bitrate.' kbps';
    }

    public function getSampleRateFormattedAttribute(): string
    {
        return $this->sample_rate.' Hz';
    }
}
