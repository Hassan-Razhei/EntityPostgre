<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تحويل رابط دائم عند تغيير معرّف عقدة (الوثيقة الحاكمة 3.7 — ADR-014).
 * المفتاح الرباعي: (scheme, entity_type, entity_id, old_identifier).
 *
 * @property string $id
 * @property string $scheme
 * @property string $entity_type
 * @property string $entity_id
 * @property string $old_identifier
 * @property string $node_id
 * @property int $http_status
 */
class NodeRedirect extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'node_redirects';

    public $timestamps = false;

    protected $fillable = [
        'scheme',
        'entity_type',
        'entity_id',
        'old_identifier',
        'node_id',
        'http_status',
        'created_at',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'created_at' => 'datetime',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(ContentNode::class, 'node_id');
    }
}
