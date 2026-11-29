<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReadingPosition extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'entity_type',
        'entity_id',
        'node_id',
        'node_slug',
        'anchor_id',
        'page_number',
        'scroll_offset',
        'timestamp',
        'progress_percentage',
        'last_read_at',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'scroll_offset' => 'integer',
        'timestamp' => 'integer',
        'progress_percentage' => 'decimal:2',
        'last_read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entity()
    {
        return $this->morphTo();
    }
}
