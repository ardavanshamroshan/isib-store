<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Product\Models\Product;

/**
 * Catalog rows that exercise stock scenarios in the admin panel and checkout.
 */
class ProductDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Product::factory()->create([
            'name' => 'Apple ID Premium',
            'price' => '49.90',
            'stock' => 25,
        ]);

        Product::factory()->create([
            'name' => 'Developer Account',
            'price' => '99.00',
            'stock' => 8,
        ]);

        Product::factory()->create([
            'name' => 'App Subscription',
            'price' => '14.99',
            'stock' => 2, // low inventory — useful for oversell demos
        ]);

        Product::factory()->outOfStock()->create([
            'name' => 'Legacy Family Share',
            'price' => '29.50',
        ]);
    }
}
