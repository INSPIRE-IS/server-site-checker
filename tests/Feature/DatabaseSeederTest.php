<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

test('the database seeder creates the configured administrator', function () {
    config()->set('admin', [
        'name' => 'Operations Admin',
        'email' => 'admin@example.test',
        'password' => 'a-secure-test-password',
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->name)->toBe('Operations Admin')
        ->and($admin->email)->toBe('admin@example.test')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-secure-test-password', $admin->password))->toBeTrue();
});

test('rerunning the seeder updates the configured administrator', function () {
    config()->set('admin', [
        'name' => 'Old Name',
        'email' => 'admin@example.test',
        'password' => 'first-secure-password',
    ]);

    $this->seed(DatabaseSeeder::class);

    config()->set('admin.name', 'Server Administrator');
    config()->set('admin.password', 'second-secure-password');

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect(User::query()->count())->toBe(1)
        ->and($admin->name)->toBe('Server Administrator')
        ->and(Hash::check('second-secure-password', $admin->password))->toBeTrue();
});

test('the database seeder refuses missing administrator credentials', function () {
    config()->set('admin', [
        'name' => null,
        'email' => null,
        'password' => null,
    ]);

    expect(fn () => $this->seed(DatabaseSeeder::class))
        ->toThrow(ValidationException::class);
});
