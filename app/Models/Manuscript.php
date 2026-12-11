<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property string|null $author
 * @property int|null $century
 * @property string|null $language
 * @property int|null $pages
 * @property string|null $publisher
 * @property string|null $location
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $century_display
 * @property-read int $age
 * @property-read string $pages_formatted
 */
class Manuscript extends Entity
{
    protected $table = 'manuscripts';

    protected $fillable = [
        'title',
        'original_title',
        'code',
        'slug',
        'status',
        'is_restricted',
        'catalog_number',
        'book_id',
        'parts',
        'scribe',
        'copy_date',
        'copy_hijri_year',
        'century',
        'script_type',
        'material_type',
        'lines_per_page',
        'folios_count',
        'pages_count',
        'quires_count',
        'width_cm',
        'height_cm',
        'repository',
        'shelf_mark',
        'collection_name',
        'country',
        'city',
        'inscriptions',
        'incipit',
        'explicit',
        'colophon',
        'notes',
        'description',
        'cover_path',
        'file_path',
        'is_autograph',
        'is_composite',
        'composite_order',
        'composite_parent_id',
        'completeness_status',
        'language_id',
        'is_verified',
        'metadata',
        'codicological_records',
        'created_at',
        'updated_at',
        // أسماء توافقية (mutators) تحفظ السلوك القديم على المخطط الجديد
        'manuscript_century',
        'manuscript_century_label',
        'manuscript_start',
        'manuscript_end',
        'pages',
        'dimensions',
        'location',
    ];

    protected function casts(): array
    {
        return [
            'is_restricted' => 'boolean',
        ];
    }

    /**
     * توافقية: manuscript_century (نص) ← century (عدد).
     */
    public function getManuscriptCenturyAttribute(): ?string
    {
        return $this->century !== null ? (string) $this->century : null;
    }

    public function setManuscriptCenturyAttribute($value): void
    {
        $digits = (int) preg_replace('/\D+/u', '', (string) $value);

        if ($digits > 0) {
            $this->attributes['century'] = $digits;
        }
    }

    /**
     * توافقية: manuscript_century_label مُشتق من century.
     */
    public function getManuscriptCenturyLabelAttribute(): ?string
    {
        return $this->century !== null ? 'القرن '.$this->century.' الميلادي' : null;
    }

    public function setManuscriptCenturyLabelAttribute($value): void
    {
        if (empty($this->attributes['century'] ?? null)) {
            $digits = (int) preg_replace('/\D+/u', '', (string) $value);
            if ($digits > 0) {
                $this->attributes['century'] = $digits;
            }
        }
    }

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
     * توافقية: dimensions ("15x30 سم") ← width_cm/height_cm.
     */
    public function getDimensionsAttribute(): ?string
    {
        if ($this->width_cm === null && $this->height_cm === null) {
            return null;
        }

        return $this->width_cm.'x'.$this->height_cm.' سم';
    }

    public function setDimensionsAttribute($value): void
    {
        if (preg_match('/(\d+(?:\.\d+)?)\s*[x×]\s*(\d+(?:\.\d+)?)/u', (string) $value, $m)) {
            $this->attributes['width_cm'] = (float) $m[1];
            $this->attributes['height_cm'] = (float) $m[2];
        }
    }

    /**
     * توافقية: location ← repository.
     */
    public function getLocationAttribute(): ?string
    {
        return $this->repository;
    }

    public function setLocationAttribute($value): void
    {
        $this->attributes['repository'] = $value;
    }

    /**
     * توافقية: manuscript_start/manuscript_end ← incipit/explicit.
     */
    public function getManuscriptStartAttribute(): ?string
    {
        return $this->incipit;
    }

    public function setManuscriptStartAttribute($value): void
    {
        $this->attributes['incipit'] = $value;
    }

    public function getManuscriptEndAttribute(): ?string
    {
        return $this->explicit;
    }

    public function setManuscriptEndAttribute($value): void
    {
        $this->attributes['explicit'] = $value;
    }

    /**
     * خصائص إضافية للمخطوطة
     */
    public function getCenturyDisplayAttribute(): string
    {
        $century = (int) $this->manuscript_century;

        if ($century <= 0) {
            return 'قبل هجرة';
        }

        $hijriCentury = max(1, (int) round((($century * 100) - 622) / 97));

        return "القرن {$century} الميلادي (القرن {$hijriCentury} الهجري تقريباً)";
    }

    public function getAgeAttribute(): int
    {
        $currentYear = (int) date('Y');
        $centuryStart = (((int) $this->manuscript_century) - 1) * 100 + 1;

        return $currentYear - $centuryStart;
    }

    public function getPagesFormattedAttribute(): string
    {
        return "{$this->pages} صفحة";
    }

    public function isAncient(): bool
    {
        return ((int) $this->manuscript_century) < 15; // قبل القرن 15
    }

    public function isModern(): bool
    {
        return ((int) $this->manuscript_century) >= 19; // بعد القرن 19
    }

    /**
     * العلاقة مع نسخ المخطوطة (Versions)
     */
    public function versions()
    {
        return $this->hasMany(Version::class, 'versionable_id', 'id')
            ->where('versionable_type', self::class);
    }
}
