<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $credentials = Validator::make(config('admin'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', Password::min(12)],
        ])->validate();

        User::query()->updateOrCreate([
            'email' => $credentials['email'],
        ], [
            'name' => $credentials['name'],
            'password' => $credentials['password'],
            'email_verified_at' => now(),
        ]);
    }
}
