<?php

namespace App\Models;

use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use Database\Factories\CheckerResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckerResult extends Model
{
    /** @use HasFactory<CheckerResultFactory> */
    use HasFactory;

    protected $fillable = [
        'checker_run_id',
        'scope',
        'check_key',
        'status',
        'application_id',
        'application_name',
        'exit_code',
        'duration_ms',
        'http_status_code',
        'redirect_count',
        'response_time_ms',
        'has_pending_migrations',
        'final_url',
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
            'check_key' => CheckKey::class,
            'status' => CheckStatus::class,
            'exit_code' => 'integer',
            'duration_ms' => 'integer',
            'http_status_code' => 'integer',
            'redirect_count' => 'integer',
            'response_time_ms' => 'integer',
            'has_pending_migrations' => 'boolean',
            'data' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(CheckerRun::class, 'checker_run_id');
    }
}
