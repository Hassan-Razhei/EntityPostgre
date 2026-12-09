<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $bio
 * @property int|null $birth_year
 * @property int|null $death_year
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Author extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected static function booted()
    {
        static::creating(function ($author) {
            if (empty($author->full_name)) {
                $author->full_name = $author->famous_name ?? 'مؤلف';
            }

            if (empty($author->famous_name)) {
                $author->famous_name = $author->full_name;
            }

            if (!$author->slug) {
                $author->slug = \App\Helpers\SlugHelper::generate($author->full_name ?? $author->famous_name ?? null) . '-' . \Illuminate\Support\Str::random(6);
            }
        });

        static::updating(function ($author) {
            if ($author->isDirty('full_name') && !$author->slug) {
                $author->slug = \App\Helpers\SlugHelper::generate($author->full_name ?? $author->famous_name ?? null) . '-' . \Illuminate\Support\Str::random(6);
            }
        });
    }

    protected $fillable = [
        'full_name',
        'famous_name',
        'slug',
        'kunya',
        'laqab',
        'nisba',
        'bio',
        'birth_hijri_year',
        'death_hijri_year',
        'birth_gregorian_year',
        'death_gregorian_year',
        'century_hijri',
        'madhab',
        'original_region',
        'viaf_id',
        'wikidata_id',
        'is_verified',
        'avatar_path',
        'metadata',
        // أسماء توافقية (mutators)
        'name',
        'century_lived',
    ];

    /**
     * الاسم المعروض: الاسم المشهور أولاً ثم الاسم الكامل.
     */
    public function getNameAttribute(): string
    {
        return $this->famous_name ?: (string) $this->full_name;
    }

    /**
     * توافقية: الكتابة إلى name تُخزَّن في full_name (والاسم المشهور إن كان فارغاً).
     */
    public function setNameAttribute($value): void
    {
        $this->attributes['full_name'] = $value;
        $this->attributes['famous_name'] = $value;
    }

    /**
     * توافقية: century_lived النصي يُحوَّل إلى رقم القرن الهجري.
     */
    public function setCenturyLivedAttribute($value): void
    {
        $digits = (int) preg_replace('/\D+/u', '', (string) $value);

        if ($digits > 0) {
            $this->attributes['century_hijri'] = $digits;
        }
    }

    /**
     * إتاحة name في تمثيل JSON للتوافق مع واجهات العرض.
     */
    protected $appends = ['name'];

    /**
     * الكتب المرتبطة بهذا المؤلف
     */
    public function books()
    {
        return $this->morphedByMany(Book::class, 'authorable');
    }

    /**
     * المرئيات المرتبطة بهذا المؤلف
     */
    public function videos()
    {
        return $this->morphedByMany(Video::class, 'authorable');
    }

    /**
     * الصوتيات المرتبطة بهذا المؤلف
     */
    public function audios()
    {
        return $this->morphedByMany(Audio::class, 'authorable');
    }

    /**
     * المخطوطات المرتبطة بهذا المؤلف
     */
    public function manuscripts()
    {
        return $this->morphedByMany(Manuscript::class, 'authorable');
    }
}
