<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\User\Models\User;

class UserDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedCustomer();
    }

    /**
     * Administrator with access to /dashboard.
     */
    protected function seedAdmin(): void
    {
        if (User::query()->where('email', 'admin@example.com')->exists()) {
            return;
        }

        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
    }

    /**
     * Regular customer without admin panel access.
     */
    protected function seedCustomer(): void
    {
        if (User::query()->where('email', 'user@example.com')->exists()) {
            return;
        }

        User::factory()->create([
            'name' => 'Customer User',
            'email' => 'user@example.com',
        ]);
    }
}
