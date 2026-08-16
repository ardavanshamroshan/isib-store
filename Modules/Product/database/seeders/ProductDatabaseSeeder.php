<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Product\Models\Product;

class ProductDatabaseSeeder extends Seeder
{
    /**
     * Catalog for the Persian storefront, covering every inventory state the
     * checkout flow has to handle: stocked, low stock, and sold out.
     */
    public function run(): void
    {
        Product::factory()->create([
            'name' => 'اپل آیدی پریمیوم',
            'price' => '450000.00',
            'stock' => 25,
        ]);

        Product::factory()->create([
            'name' => 'اکانت توسعه‌دهنده اپل',
            'price' => '2450000.00',
            'stock' => 8,
        ]);

        Product::factory()->create([
            'name' => 'اشتراک اپلیکیشن‌ها',
            'price' => '189000.00',
            'stock' => 2,
        ]);

        Product::factory()->outOfStock()->create([
            'name' => 'اشتراک خانوادگی',
            'price' => '320000.00',
        ]);
    }
}
