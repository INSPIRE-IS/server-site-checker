<?php

namespace Database\Factories;

use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CheckerResult> */
class CheckerResultFactory extends Factory
{
    protected $model = CheckerResult::class;

    public function definition(): array
    {
        return [
            'checker_run_id' => CheckerRun::factory(),
            'scope' => CheckScope::Server,
            'check_key' => CheckKey::ConfiguredPhpVersion,
            'status' => CheckStatus::Pending,
        ];
    }
}
