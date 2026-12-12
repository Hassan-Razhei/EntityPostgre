<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $versionable_id
 * @property string $versionable_type
 * @property string|null $publisher_id
 * @property int|null $language_id
 * @property int|null $shelf_id
 * @property string|null $title
 * @property string|null $file_path
 * @property string|null $cover_path
 * @property string|null $format
 * @property int $file_size
 * @property string|null $isbn
 * @property int|null $pages
 * @property int|null $published_year
 * @property int $edition_number
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Model $versionable
 * @property-read Publisher|null $publisher
 *
 * @mixin Builder
 *
 * @property-read Language|null $language
 * @property-read Shelf|null $shelf
 * @property-read string|null $file_url
 */
class Version extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'versionable_id',
        'versionable_type',
        'publisher_id',
        'language_id',
        'shelf_id',
        'title',
        'file_path',
        'cover_path',
        'format',
        'file_size_bytes',
        'file_size',
        'isbn',
        'pages_count',
        'pages',
        'edition_gregorian_year',
        'published_year',
        'edition_hijri_year',
        'edition_number',
        'is_default',
        'ocr_status',
        'metadata',
    ];

    /**
     * توافقية: pages ← pages_count.
     */
    public function getPagesAttribute(): ?int
    {
        return $this->pages_count !== null ? (int) $this->pages_count : null;
    }

    public function setPagesAttribute($value): void
    {
        $this->attributes['pages_count'] = $value;
    }

    /**
     * توافقية: published_year ← edition_gregorian_year.
     */
    public function getPublishedYearAttribute(): ?int
    {
        return $this->edition_gregorian_year !== null ? (int) $this->edition_gregorian_year : null;
    }

    public function setPublishedYearAttribute($value): void
    {
        $this->attributes['edition_gregorian_year'] = $value;
    }

    /**
     * توافقية: file_size ← file_size_bytes.
     */
    public function getFileSizeAttribute(): ?int
    {
        return $this->file_size_bytes !== null ? (int) $this->file_size_bytes : null;
    }

    public function setFileSizeAttribute($value): void
    {
        $this->attributes['file_size_bytes'] = $value;
    }

    /**
     * العنصر المرتبط بهذه النسخة (كتاب، فيديو، إلخ)
     */
    public function versionable()
    {
        return $this->morphTo();
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function language()
    {
        return $this->belongsTo(Language::class);
    }

    public function shelf()
    {
        return $this->belongsTo(Shelf::class);
    }

    protected $appends = ['file_url', 'cover_url'];

    public function getFileUrlAttribute(): ?string
    {
        if (empty($this->file_path)) {
            return null;
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return $this->file_path;
        }

        return Storage::disk('media')->url($this->file_path);
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (empty($this->cover_path)) {
            return null;
        }

        if (str_starts_with($this->cover_path, 'http://') || str_starts_with($this->cover_path, 'https://')) {
            return $this->cover_path;
        }

        return Storage::disk('media')->url($this->cover_path);
    }
}
