<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Delivery\Database\Seeders\DeliveryDatabaseSeeder;
use Modules\Order\Database\Seeders\OrderDatabaseSeeder;
use Modules\Payment\Database\Seeders\PaymentDatabaseSeeder;
use Modules\Product\Database\Seeders\ProductDatabaseSeeder;
use Modules\User\Database\Seeders\UserDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo dataset for local development and assignment walkthroughs.
     *
     * Order matters: users → products → orders → payments → delivery attempts.
     */
    public function run(): void
    {
        $this->call([
            UserDatabaseSeeder::class,
            ProductDatabaseSeeder::class,
            OrderDatabaseSeeder::class,
            PaymentDatabaseSeeder::class,
            DeliveryDatabaseSeeder::class,
        ]);
    }
}
