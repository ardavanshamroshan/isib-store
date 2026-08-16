<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\User\Models\User;

/**
 * Demo accounts for local panels and API exercises.
 *
 * Authorization is the existing `is_admin` flag (OrderPolicy::before), not a
 * separate roles package. Password for every seeded user: `password`.
 */
class UserDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'iSib Admin',
            'email' => 'admin@isib.test',
        ]);

        User::factory()->create([
            'name' => 'Customer One',
            'email' => 'customer1@isib.test',
        ]);

        User::factory()->create([
            'name' => 'Customer Two',
            'email' => 'customer2@isib.test',
        ]);

        User::factory()->create([
            'name' => 'Customer Three',
            'email' => 'customer3@isib.test',
        ]);
    }
}
