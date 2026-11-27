<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $id
 * @property string $content_node_id
 * @property string $entity_type
 * @property string $entity_id
 * @property int $chunk_index
 * @property string|null $hierarchy_path
 * @property string $content
 * @property string $normalized_content
 * @property array<int, float>|null $embedding
 * @property int $estimated_tokens
 * @property string|null $embedding_model
 * @property string $content_hash
 * @property array<string, mixed>|null $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @mixin Builder
 */
class ContentChunk extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'content_chunks';

    protected $fillable = [
        'content_node_id',
        'entity_type',
        'entity_id',
        'chunk_index',
        'hierarchy_path',
        'content',
        'normalized_content',
        'embedding',
        'estimated_tokens',
        'embedding_model',
        'content_hash',
        'metadata',
    ];

    protected $casts = [
        'chunk_index' => 'integer',
        'estimated_tokens' => 'integer',
        'metadata' => 'array',
        'embedding' => 'array',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(ContentNode::class, 'content_node_id');
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }
}
