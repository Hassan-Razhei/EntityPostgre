<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $entity_id
 * @property string $entity_type
 * @property string $user_id
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property-read User $user
 */
class Deletion extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'entity_id',
        'entity_type',
        'user_id',
        'reason',
        'snapshot_data',
        'data',
    ];

    protected $casts = [
        'snapshot_data' => 'array',
        'data' => 'array',
    ];

    /**
     * توافقية: data القديم يُخزَّن في snapshot_data (العمود المعتمد في المخطط 3.11).
     */
    public function setDataAttribute($value): void
    {
        $this->attributes['snapshot_data'] = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    public function getDataAttribute(): array
    {
        return is_array($this->snapshot_data) ? $this->snapshot_data : [];
    }

    public $timestamps = false;

    /**
     * المخطط يفرض snapshot_data NOT NULL (الوثيقة 3.11)؛ نضمن لقطة افتراضية
     * عند الإنشاء البرمجي دون تمريرها.
     */
    protected static function booted(): void
    {
        static::creating(function (Deletion $deletion) {
            if (empty($deletion->snapshot_data)) {
                $deletion->snapshot_data = [];
            }
        });
    }

    /**
     * Get the parent entity model.
     */
    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
