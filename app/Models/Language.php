<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Builder
 */
class Language extends Model
{
    use HasFactory, HasUuids;

    /**
     * جدول اللغات يحمل created_at فقط (الوثيقة الحاكمة 3.2).
     */
    public $timestamps = false;

    protected $fillable = [
        'code',
        'name_arabic',
        'name_native',
        'direction',
        'is_active',
        // توافقية: name قديم يُخزَّن في name_arabic
        'name',
    ];

    /**
     * توافقية: name ← name_arabic.
     */
    public function getNameAttribute(): ?string
    {
        return $this->name_arabic;
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['name_arabic'] = $value;

        if (empty($this->attributes['name_native'] ?? null)) {
            $this->attributes['name_native'] = $value;
        }
    }

    public function versions()
    {
        return $this->hasMany(Version::class);
    }

    public function books()
    {
        return $this->hasManyThrough(
            Book::class,
            Version::class,
            'language_id',
            'id',
            'id',
            'versionable_id'
        )->where('versions.versionable_type', 'book');
    }

    public function audios()
    {
        return $this->hasManyThrough(
            Audio::class,
            Version::class,
            'language_id',
            'id',
            'id',
            'versionable_id'
        )->where('versions.versionable_type', 'audio');
    }

    public function videos()
    {
        return $this->hasManyThrough(
            Video::class,
            Version::class,
            'language_id',
            'id',
            'id',
            'versionable_id'
        )->where('versions.versionable_type', 'video');
    }

    public function manuscripts()
    {
        return $this->hasManyThrough(
            Manuscript::class,
            Version::class,
            'language_id',
            'id',
            'id',
            'versionable_id'
        )->where('versions.versionable_type', 'manuscript');
    }
}
