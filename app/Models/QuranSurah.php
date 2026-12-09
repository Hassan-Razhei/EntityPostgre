<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * سورة من السجل المعياري الحاكم (الوثيقة الحاكمة 3.1).
 *
 * @property string $id
 * @property string $name_arabic
 * @property string $name_english
 * @property string $revelation_type
 * @property int $ayahs_count
 * @property int $order_index
 */
class QuranSurah extends Model
{
    use HasFactory;

    protected $table = 'quran_surahs';

    /** الجدول بلا updated_at (الوثيقة الحاكمة 3.1). */
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name_arabic',
        'name_english',
        'revelation_type',
        'ayahs_count',
        'order_index',
    ];

    protected $casts = [
        'ayahs_count' => 'integer',
        'order_index' => 'integer',
    ];

    public function ayahs(): HasMany
    {
        return $this->hasMany(QuranAyah::class, 'surah_id')->orderBy('ayah_number');
    }
}
