<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $library_name
 * @property string|null $hall_name
 * @property string|null $cabinet_number
 * @property string|null $shelf_number
 * @property string|null $description
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Shelf extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'library_name',
        'hall_name',
        'cabinet_number',
        'shelf_number',
        'description',
        // أسماء توافقية (mutators) تحفظ سلوك الواجهة والاختبارات القديمة
        'location_code',
        'capacity',
    ];

    protected static function booted(): void
    {
        static::creating(function (Shelf $shelf) {
            if (empty($shelf->slug)) {
                $base = $shelf->name ?: ('خزانة '.($shelf->shelf_number ?? Str::random(4)));
                $shelf->name = $shelf->name ?: $base;
                $shelf->slug = Str::slug($base).'-'.Str::random(6);
            }
        });
    }

    /**
     * توافقية: location_code ← shelf_number.
     */
    public function getLocationCodeAttribute(): ?string
    {
        return $this->shelf_number;
    }

    public function setLocationCodeAttribute($value): void
    {
        $this->attributes['shelf_number'] = $value;
    }

    /**
     * توافقية: capacity عمود غير موجود في المخطط؛ يُهمل بصمت بدل كسر الحفظ.
     */
    public function setCapacityAttribute($value): void
    {
        // لا عمود مقابل في المخطط الحالي (انظر الوثيقة الحاكمة 3.3).
    }

    public function getCapacityAttribute(): ?int
    {
        return null;
    }

    public function versions()
    {
        return $this->hasMany(Version::class);
    }
}
