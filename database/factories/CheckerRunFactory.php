<?php

namespace Database\Factories;

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunProfile;
use App\Enums\CheckerRunType;
use App\Models\CheckerRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CheckerRun> */
class CheckerRunFactory extends Factory
{
    protected $model = CheckerRun::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => CheckerRunType::Manual,
            'profile' => CheckerRunProfile::Full,
            'status' => CheckerRunStatus::Queued,
            'progress' => 0,
            'total_checks' => 0,
            'completed_checks' => 0,
        ];
    }
}
