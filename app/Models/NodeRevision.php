<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * سجل مراجعة تاريخية لعقدة (الوثيقة الحاكمة 3.8).
 * الجدول يحمل created_at فقط.
 *
 * @property string $id
 * @property string $node_type
 * @property string $node_id
 * @property int $version_number
 * @property string $content_hash
 * @property string $title
 */
class NodeRevision extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'node_revisions';

    public $timestamps = false;

    protected $fillable = [
        'node_type',
        'node_id',
        'version_number',
        'content_hash',
        'title',
        'content_html',
        'content_json',
        'plain_text',
        'word_count',
        'char_count',
        'change_summary',
        'reason',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'word_count' => 'integer',
        'char_count' => 'integer',
        'content_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function node(): MorphTo
    {
        return $this->morphTo('node', 'node_type', 'node_id');
    }
}
