<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $invocation_id
 * @property string|null $user_id
 * @property string|null $conversation_id
 * @property string $operation
 * @property string|null $agent_class
 * @property string $provider
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cache_read_tokens
 * @property int $reasoning_tokens
 * @property int $total_tokens
 * @property string $estimated_cost_usd
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @mixin Builder
 */
class AiUsageLog extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'ai_usage_logs';

    protected $fillable = [
        'invocation_id',
        'user_id',
        'conversation_id',
        'operation',
        'agent_class',
        'provider',
        'model',
        'input_tokens',
        'output_tokens',
        'cache_read_tokens',
        'reasoning_tokens',
        'total_tokens',
        'estimated_cost_usd',
    ];

    protected $casts = [
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'cache_read_tokens' => 'integer',
        'reasoning_tokens' => 'integer',
        'total_tokens' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
