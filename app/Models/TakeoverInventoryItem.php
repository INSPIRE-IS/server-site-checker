<?php

namespace App\Models;

use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Enums\TakeoverInventoryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TakeoverInventoryItem extends Model
{
    protected $fillable = [
        'takeover_run_id',
        'scope',
        'key',
        'status',
        'application_id',
        'application_name',
        'exit_code',
        'duration_ms',
        'stdout',
        'stderr',
        'data',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scope' => CheckScope::class,
            'key' => TakeoverInventoryKey::class,
            'status' => CheckStatus::class,
            'exit_code' => 'integer',
            'duration_ms' => 'integer',
            'data' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(TakeoverRun::class, 'takeover_run_id');
    }
}
