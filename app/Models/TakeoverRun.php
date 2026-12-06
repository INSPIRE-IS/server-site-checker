<?php

namespace App\Models;

use App\Enums\CheckerRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TakeoverRun extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'progress',
        'total_steps',
        'completed_steps',
        'summary',
        'failure_reason',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CheckerRunStatus::class,
            'progress' => 'integer',
            'total_steps' => 'integer',
            'completed_steps' => 'integer',
            'summary' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TakeoverInventoryItem::class);
    }
}
