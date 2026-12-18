<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ConfirmCheckerWorker implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $cacheKey) {}

    public function handle(): void
    {
        if (Cache::has($this->cacheKey)) {
            Cache::put($this->cacheKey, 'processed', now()->addMinutes(5));
        }
    }
}
