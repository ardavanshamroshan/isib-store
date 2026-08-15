<?php

use Database\Seeders\DatabaseSeeder;
use Modules\User\Models\User;

test('seeder creates an admin and a non-admin user', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->sole();
    $customer = User::query()->where('email', 'user@example.com')->sole();

    expect($admin->isAdmin())->toBeTrue()
        ->and($customer->isAdmin())->toBeFalse()
        ->and(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
});

test('seeder is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(2);
});
