<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * آية قرآنية من السجل المعياري الحاكم (الوثيقة الحاكمة 3.1).
 * النص يُستورد من مصدر موثوق فقط؛ لا يُولَّد ولا يُختلَق.
 *
 * @property int $id
 * @property string $uuid
 * @property string $surah_id
 * @property int $ayah_number
 * @property int $juz
 * @property int $hizb
 * @property int $rub
 * @property int $page
 * @property int|null $manzil
 * @property string|null $sajdah_type
 * @property string $text_uthmani
 * @property string $text_imlaei
 * @property array $content_json
 * @property array $metadata
 * @property string|null $canonical_urn
 */
class QuranAyah extends Model
{
    use HasFactory;

    protected $table = 'quran_ayahs';

    /** الجدول بلا updated_at (الوثيقة الحاكمة 3.1). */
    public $timestamps = false;

    protected $fillable = [
        'id',
        'surah_id',
        'ayah_number',
        'juz',
        'hizb',
        'rub',
        'page',
        'manzil',
        'sajdah_type',
        'text_uthmani',
        'text_imlaei',
        'content_json',
        'metadata',
    ];

    protected $casts = [
        'id' => 'integer',
        'ayah_number' => 'integer',
        'juz' => 'integer',
        'hizb' => 'integer',
        'rub' => 'integer',
        'page' => 'integer',
        'manzil' => 'integer',
        'content_json' => 'array',
        'metadata' => 'array',
    ];

    public function surah(): BelongsTo
    {
        return $this->belongsTo(QuranSurah::class, 'surah_id');
    }

    protected static function booted(): void
    {
        static::creating(function (QuranAyah $ayah) {
            if (empty($ayah->content_json)) {
                $ayah->content_json = ['type' => 'doc', 'content' => []];
            }
        });
    }
}
