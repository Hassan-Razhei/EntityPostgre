<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * نسب الذرات المنشطرة أو المدمجة (الوثيقة الحاكمة 3.9.1 — ADR-012).
 *
 * @property string $id
 * @property string $entity_type
 * @property string $entity_id
 * @property string $old_anchor_id
 * @property string|null $new_anchor_id
 * @property string $action
 */
class BlockLineage extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'block_lineage';

    public $timestamps = false;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'old_anchor_id',
        'new_anchor_id',
        'action',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function scopeForEntity($query, string $type, string $id)
    {
        return $query->where('entity_type', $type)->where('entity_id', $id);
    }
}
