<?php

namespace App\Models;

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunProfile;
use App\Enums\CheckerRunType;
use Database\Factories\CheckerRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CheckerRun extends Model
{
    /** @use HasFactory<CheckerRunFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'profile',
        'status',
        'progress',
        'total_checks',
        'completed_checks',
        'summary',
        'failure_reason',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => CheckerRunType::class,
            'profile' => CheckerRunProfile::class,
            'status' => CheckerRunStatus::class,
            'progress' => 'integer',
            'total_checks' => 'integer',
            'completed_checks' => 'integer',
            'summary' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(CheckerResult::class);
    }
}
