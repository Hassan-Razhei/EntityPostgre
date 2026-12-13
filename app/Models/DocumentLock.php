<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * قفل تحرير مستند كامل (Full View).
 *
 * @property int $id
 * @property string $entity_type
 * @property string $entity_id
 * @property string $user_id
 * @property string $lock_token
 * @property Carbon $locked_at
 * @property Carbon $expires_at
 */
class DocumentLock extends Model
{
    use HasFactory;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'user_id',
        'lock_token',
        'locked_at',
        'expires_at',
    ];

    protected $casts = [
        'locked_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}
