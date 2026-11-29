<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $id
 * @property string $entity_id
 * @property string $entity_type
 * @property string $user_id
 * @property string $action
 * @property array|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property-read \App\Models\User $user
 * @property-read \Illuminate\Database\Eloquent\Model $entity
 */
class Activity extends Model
{
    use HasFactory, HasUuids;

    /**
     * سجل تدقيق غير قابل للتعديل: الجدول يحمل created_at فقط (الوثيقة الحاكمة، سطر 1711–1723).
     * الاعتماد على DEFAULT NOW() لختم الإنشاء.
     */
    public $timestamps = false;

    protected $fillable = [
        'activity_type',
        'description',
        'user_id',
        'entity_id',
        'entity_type',
        'changes'
    ];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
