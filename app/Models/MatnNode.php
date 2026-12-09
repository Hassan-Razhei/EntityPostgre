<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * عقدة متن تأسيسي (الوثيقة الحاكمة 3.3 — السجل المعياري الثاني).
 * المتن يُسجَّل أولاً ككتاب أو مخطوط، ثم تُفرز جمله/أبياته هنا.
 *
 * @property string $id
 * @property string|null $canonical_urn
 * @property string $matn_entity_type
 * @property string $matn_entity_id
 * @property string|null $author_id
 * @property string|null $parent_id
 * @property string $type
 * @property string $matn_style
 * @property int|null $bayt_number
 * @property string|null $meter
 * @property string|null $rhyme
 * @property string|null $title
 * @property int $order_index
 * @property array $content_json
 * @property string $plain_text
 * @property array $commentaries
 * @property array $metadata
 */
class MatnNode extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'matn_nodes';

    protected $fillable = [
        'canonical_urn',
        'matn_entity_type',
        'matn_entity_id',
        'author_id',
        'parent_id',
        'type',
        'matn_style',
        'bayt_number',
        'meter',
        'rhyme',
        'title',
        'order_index',
        'content_json',
        'plain_text',
        'commentaries',
        'metadata',
    ];

    protected $casts = [
        'bayt_number' => 'integer',
        'order_index' => 'integer',
        'content_json' => 'array',
        'commentaries' => 'array',
        'metadata' => 'array',
    ];

    /**
     * الأصل الذي ينتمي إليه المتن (كتاب أو مخطوط).
     */
    public function matnEntity(): MorphTo
    {
        return $this->morphTo('matnEntity', 'matn_entity_type', 'matn_entity_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order_index');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class, 'author_id');
    }

    /**
     * شروح هذه الجملة/البيت (ADR-016: تُخزَّن هنا لا في knowledge_links).
     */
    public function commentariesList(): array
    {
        return (array) ($this->commentaries ?? []);
    }
}
