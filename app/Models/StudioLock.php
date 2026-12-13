<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * قفل تحرير مؤقت لعقدة استوديو (ADR-009 و ADR-013).
 *
 * @property string $node_id
 * @property string $user_id
 * @property string $lock_token
 * @property Carbon $locked_at
 * @property Carbon $expires_at
 */
class StudioLock extends Model
{
    use HasFactory;

    protected $table = 'studio_locks';

    protected $primaryKey = 'node_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = [
        'node_id',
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
