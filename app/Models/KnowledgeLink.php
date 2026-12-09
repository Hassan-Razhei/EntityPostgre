<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * حافة في شبكة المعرفة (الوثيقة الحاكمة 3.9 — ADR-003/ADR-016).
 * لا تُستخدم لتخزين شروح المتون؛ تلك تُحفظ في matn_nodes.commentaries.
 *
 * @property string $id
 * @property string $source_urn
 * @property string $target_urn
 * @property string $source_type
 * @property string $source_id
 * @property string|null $source_anchor_id
 * @property string $target_type
 * @property string $target_id
 * @property string|null $target_anchor_id
 * @property string $relation_type
 * @property bool $is_bidirectional
 * @property string $weight
 * @property string $confidence
 * @property array $metadata
 */
class KnowledgeLink extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'knowledge_links';

    /** الجدول يحمل created_at فقط (الوثيقة الحاكمة 3.9). */
    public $timestamps = false;

    protected $fillable = [
        'source_urn',
        'target_urn',
        'source_type',
        'source_id',
        'source_anchor_id',
        'target_type',
        'target_id',
        'target_anchor_id',
        'relation_type',
        'is_bidirectional',
        'weight',
        'confidence',
        'metadata',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'is_bidirectional' => 'boolean',
        'weight' => 'decimal:2',
        'confidence' => 'decimal:2',
        'metadata' => 'array',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function source(): MorphTo
    {
        return $this->morphTo('source', 'source_type', 'source_id');
    }

    public function target(): MorphTo
    {
        return $this->morphTo('target', 'target_type', 'target_id');
    }

    /**
     * بناء URN موحد لكيان.
     */
    public static function urnFor(string $type, string $id, ?string $anchor = null): string
    {
        return $anchor
            ? sprintf('urn:entity:%s:%s#%s', $type, $id, $anchor)
            : sprintf('urn:entity:%s:%s', $type, $id);
    }
}
